<?php

namespace App\Services;

use App\Support\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Ally's AI fallback (Groq). Used only when the keyword rules do not
 * understand a typed question. The model never writes an answer: it only picks
 * one of the helper's topics and, where named, the stops. The chat then answers
 * from this system's own data. Anything outside the allowed topics or stops is
 * thrown away, and any failure simply means "not understood".
 */
class HelperAi
{
    public const TOPICS = ['bus', 'fare', 'news', 'lost', 'contact', 'discount', 'complaint', 'ticket', 'urgent', 'hello', 'about', 'thanks', 'howareyou', 'offtopic', 'guide', 'restricted', 'whatIs', 'howWorks', 'free', 'privacy', 'whoMade'];

    /** Topics that can be answered together with the main one ("next bus and how much?"). */
    public const ALSO = ['bus', 'fare', 'news', 'contact', 'discount'];

    /**
     * Towns and landmarks along the route that are not stops, with the stop
     * they are nearest to (by stop name). Ally says which stop she used.
     */
    public const NEAR = [
        'Lapasan' => 'CDO Agora Terminal', 'Puerto' => 'CDO Agora Terminal', 'Agora' => 'CDO Agora Terminal',
        'Alae' => 'Manolo Fortich', 'Camp Phillips' => 'Manolo Fortich', 'Del Monte' => 'Manolo Fortich', 'Dahilayan' => 'Manolo Fortich', 'Tankulan' => 'Manolo Fortich', 'Sumilao' => 'Manolo Fortich',
        'Impasugong' => 'Malaybalay', 'Casisang' => 'Malaybalay', 'Aglayan' => 'Malaybalay',
        'Bagontaas' => 'Valencia', 'Lumbo' => 'Valencia',
        'Musuan' => 'Maramag', 'CMU' => 'Maramag', 'Central Mindanao University' => 'Maramag', 'Dologon' => 'Maramag', 'Base Camp' => 'Maramag',
        'Dangcagan' => 'Kibawe',
    ];

    /** Parts of the passenger pages the helper can point at. */
    public const PLACES = ['track', 'route', 'fare', 'matrix', 'news', 'lost', 'lang', 'theme', 'help', 'privacy'];

    public function __construct(private Settings $settings) {}

    public function enabled(): bool
    {
        return (bool) $this->settings->get('helper.ai') && filled(config('services.groq.key'));
    }

    /**
     * @param  array<int, string>  $stops  stop id => name
     * @param  array{topic?: string|null, from?: int|null, to?: int|null, recent?: array<int, string>}  $context  the chat so far
     * @return array{topic: string|null, from: int|null, to: int|null, place: string|null, also: string|null, cls: string|null, disc: bool, near: string|null}
     */
    public function sort(string $question, array $stops, array $context = []): array
    {
        $none = ['topic' => null, 'from' => null, 'to' => null, 'place' => null, 'also' => null, 'cls' => null, 'disc' => false, 'near' => null];
        $question = trim(mb_substr($question, 0, 300));
        if (! $this->enabled() || $question === '') {
            return $none;
        }

        $context = $this->context($context, $stops);
        $key = 'helper-ai4:'.sha1(mb_strtolower($question).'|'.implode(',', array_keys($stops)).'|'.json_encode($context));

        if (is_array($hit = Cache::get($key))) {
            return $hit;
        }

        try {
            $reply = Http::withToken(config('services.groq.key'))
                ->timeout(config('services.groq.timeout', 6))
                ->acceptJson()
                ->post('https://api.groq.com/openai/v1/chat/completions', $this->request($question, $stops, $context))
                ->throw()
                ->json('choices.0.message.content');
        } catch (Throwable $e) {
            // Groq down, slow, out of free quota or a bad key: the chat shows its menu.
            Log::warning('Ally AI sorting failed: '.$e->getMessage());

            return $none;
        }

        $result = $this->clean(json_decode((string) $reply, true), $stops);
        Cache::put($key, $result, now()->addDay()); // the same question is not sent twice

        return $result;
    }

    /**
     * gpt-oss models think before they answer, so they get room for that
     * (kept short with low reasoning effort); other models need only the JSON.
     *
     * @param  array<int, string>  $stops
     * @return array<string, mixed>
     */
    private function request(string $question, array $stops, array $context = []): array
    {
        $model = (string) config('services.groq.model');
        $thinks = str_starts_with($model, 'openai/gpt-oss');

        return [
            'model' => $model,
            'temperature' => 0,
            'max_completion_tokens' => $thinks ? 700 : 140,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'system', 'content' => $this->instructions($stops)],
                ['role' => 'user', 'content' => $this->withContext($question, $context, $stops)],
            ],
        ] + ($thinks ? ['reasoning_effort' => 'low', 'include_reasoning' => false] : []);
    }

    /** @param array<int, string> $stops */
    private function instructions(array $stops): string
    {
        $list = collect($stops)->map(fn ($name, $id) => "{$id}={$name}")->implode(', ');
        $near = collect(self::NEAR)->map(fn ($stop, $town) => "{$town} = {$stop}")->implode(', ');

        return <<<TXT
        You sort a bus passenger's message for Pabama bus lines in Bukidnon, Philippines.
        The message may be English, Tagalog, Bisaya (Cebuano) or a mix.
        Reply with JSON only: {"topic": ..., "from": ..., "to": ..., "place": ..., "also": ..., "cls": ..., "disc": ..., "near": ...}.
        Read for meaning, not keywords: passengers write short, misspelled, mixed-language or texting-style messages
        (pila = how much, asa/nasaan = where, kanus-a/kailan = when, plete/pamasahe = fare, padulong/papunta = going to, gikan/galing = from, taga X = lives in X, naa ko sa X = I am at X, byahe/biyahe = trip, karong gabii/ngayong gabi = tonight).
        topic is one of:
        bus (when the next bus arrives, where a bus is, or whether there is still a trip today or tonight), fare (how much a trip costs),
        news (announcements, schedules, advisories), lost (lost or left item),
        contact (hotline, office, hours, email), discount (student, senior, PWD),
        complaint (report bad service, overcharging, rude staff, reckless driving),
        ticket (status of a complaint ticket), urgent (accident, injury, crime, danger),
        hello (greeting only), about (asks who or what the helper or bot is, what kind of bot it is, or what it can do),
        thanks (thanking), howareyou (small talk such as how are you),
        whatIs (what ByahengPabama or this website is), howWorks (how arrival times are known or how accurate they are),
        free (whether it costs anything or needs an account or app), privacy (personal data, tracking, location),
        whoMade (who made or developed the system or the helper),
        guide (asks where something is on this website or how to use it: then set place),
        restricted (asks about admin, staff, Line Inspector, login or any staff-only page),
        offtopic (anything not about Pabama buses, fares, stops, announcements or complaints:
        weather, homework, other companies, jokes, general questions), or null if unsure.
        from and to are stop ids from this list, or null: {$list}.
        For bus, put the passenger's waiting stop in from and where they are going in to.
        For fare, from is where they get on and to is where they get off. If only one stop is named,
        put it in to (where they are going) unless they say they get on there (from, gikan, mula, galing).
        Match stop names loosely (Valencia City = Valencia, CDO or Cagayan = CDO Agora Terminal).
        Towns and landmarks that are not stops count as their nearest stop: {$near}.
        When you used one of them, set near to the town or landmark as the passenger wrote it; else null.
        If "Earlier in this chat" is given and the new message is a follow-up (for example "how about Valencia?",
        "aircon?", "pila sa student?", "unsa pa?", "ug sa Maramag?"), keep the earlier topic and stops and change only
        what the new message changes.
        also is a second topic when the message clearly asks two things (for example the next bus and the fare),
        one of bus, fare, news, contact, discount; else null.
        cls is "ordinary", "aircon", "deluxe", "super_deluxe" or "luxury" when the passenger names a bus class; else null.
        disc is true when they ask about the student, senior or PWD fare; else false.
        place is only for topic guide, one of: track (bus tracking page), route (route map),
        fare (fare calculator), matrix (fare matrix), news (announcements page), lost (lost and found),
        lang (language switch), theme (light or dark mode), help (help tour), privacy (data privacy page); else null.
        Never answer the question yourself.
        TXT;
    }

    /**
     * Keep only what the helper knows how to use.
     *
     * @param  array<int, string>  $stops
     * @return array{topic: string|null, from: int|null, to: int|null, place: string|null}
     */
    private function clean(mixed $data, array $stops): array
    {
        $data = is_array($data) ? $data : [];
        $topic = in_array($data['topic'] ?? null, self::TOPICS, true) ? $data['topic'] : null;
        $stop = fn ($v) => is_numeric($v) && isset($stops[(int) $v]) ? (int) $v : null;
        $from = $stop($data['from'] ?? null);
        $to = $stop($data['to'] ?? null);

        $also = in_array($data['also'] ?? null, self::ALSO, true) && ($data['also'] ?? null) !== $topic ? $data['also'] : null;
        $near = is_string($data['near'] ?? null) ? collect(array_keys(self::NEAR))->first(fn ($n) => mb_strtolower($n) === mb_strtolower(trim($data['near']))) : null;

        return [
            'topic' => $topic,
            'from' => $topic ? $from : null,
            'to' => $topic && $to !== $from ? $to : null,
            'place' => $topic === 'guide' && in_array($data['place'] ?? null, self::PLACES, true) ? $data['place'] : null,
            'also' => $topic ? $also : null,
            'cls' => $topic && \App\Enums\BusClass::tryFrom((string) ($data['cls'] ?? '')) ? $data['cls'] : null,
            'disc' => $topic && ($data['disc'] ?? false) === true,
            'near' => $topic ? $near : null,
        ];
    }

    /**
     * Only what the chat already showed: the last topic and stops, and up to
     * two earlier messages of the passenger (short). Nothing else is sent.
     *
     * @param  array<string, mixed>  $context
     * @param  array<int, string>  $stops
     * @return array{topic: string|null, from: int|null, to: int|null, recent: array<int, string>}
     */
    private function context(array $context, array $stops): array
    {
        $stop = fn ($v) => is_numeric($v) && isset($stops[(int) $v]) ? (int) $v : null;
        $recent = collect($context['recent'] ?? [])->filter(fn ($m) => is_string($m) && trim($m) !== '')
            ->map(fn ($m) => mb_substr(trim($m), 0, 160))->take(-2)->values()->all();

        return [
            'topic' => in_array($context['topic'] ?? null, self::TOPICS, true) ? $context['topic'] : null,
            'from' => $stop($context['from'] ?? null),
            'to' => $stop($context['to'] ?? null),
            'recent' => $recent,
        ];
    }

    /** @param array<int, string> $stops */
    private function withContext(string $question, array $context, array $stops): string
    {
        if (! $context['topic'] && ! $context['recent']) {
            return $question;
        }
        $lines = ['Earlier in this chat:'];
        foreach ($context['recent'] as $m) {
            $lines[] = "- passenger: {$m}";
        }
        if ($context['topic']) {
            $lines[] = '- last answer: topic '.$context['topic']
                .($context['from'] ? ', from '.$context['from'].' ('.$stops[$context['from']].')' : '')
                .($context['to'] ? ', to '.$context['to'].' ('.$stops[$context['to']].')' : '');
        }

        return implode("\n", $lines)."\n\nNew message: {$question}";
    }
}
