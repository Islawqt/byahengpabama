<?php

namespace App\Services;

use App\Support\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Ate Ally's AI fallback (Groq). Used only when the keyword rules do not
 * understand a typed question. The model never writes an answer: it only picks
 * one of the helper's topics and, where named, the stops. The chat then answers
 * from this system's own data. Anything outside the allowed topics or stops is
 * thrown away, and any failure simply means "not understood".
 */
class HelperAi
{
    public const TOPICS = ['bus', 'fare', 'news', 'lost', 'contact', 'discount', 'complaint', 'ticket', 'urgent', 'hello', 'about', 'thanks', 'howareyou', 'offtopic', 'guide', 'restricted', 'joke', 'whatIs', 'howWorks', 'free', 'privacy', 'whoMade'];

    /** Parts of the passenger pages the helper can point at. */
    public const PLACES = ['track', 'route', 'fare', 'matrix', 'news', 'lost', 'lang', 'theme', 'help', 'privacy'];

    public function __construct(private Settings $settings) {}

    public function enabled(): bool
    {
        return (bool) $this->settings->get('helper.ai') && filled(config('services.groq.key'));
    }

    /**
     * @param  array<int, string>  $stops  stop id => name
     * @return array{topic: string|null, from: int|null, to: int|null, place: string|null}
     */
    public function sort(string $question, array $stops): array
    {
        $none = ['topic' => null, 'from' => null, 'to' => null, 'place' => null];
        $question = trim(mb_substr($question, 0, 300));
        if (! $this->enabled() || $question === '') {
            return $none;
        }

        $key = 'helper-ai3:'.sha1(mb_strtolower($question).'|'.implode(',', array_keys($stops)));

        if (is_array($hit = Cache::get($key))) {
            return $hit;
        }

        try {
            $reply = Http::withToken(config('services.groq.key'))
                ->timeout(config('services.groq.timeout', 6))
                ->acceptJson()
                ->post('https://api.groq.com/openai/v1/chat/completions', $this->request($question, $stops))
                ->throw()
                ->json('choices.0.message.content');
        } catch (Throwable $e) {
            // Groq down, slow, out of free quota or a bad key: the chat shows its menu.
            Log::warning('Ate Ally AI sorting failed: '.$e->getMessage());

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
    private function request(string $question, array $stops): array
    {
        $model = (string) config('services.groq.model');
        $thinks = str_starts_with($model, 'openai/gpt-oss');

        return [
            'model' => $model,
            'temperature' => 0,
            'max_completion_tokens' => $thinks ? 600 : 100,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'system', 'content' => $this->instructions($stops)],
                ['role' => 'user', 'content' => $question],
            ],
        ] + ($thinks ? ['reasoning_effort' => 'low', 'include_reasoning' => false] : []);
    }

    /** @param array<int, string> $stops */
    private function instructions(array $stops): string
    {
        $list = collect($stops)->map(fn ($name, $id) => "{$id}={$name}")->implode(', ');

        return <<<TXT
        You sort a bus passenger's message for Pabama bus lines in Bukidnon, Philippines.
        The message may be English, Tagalog, Bisaya (Cebuano) or a mix.
        Reply with JSON only: {"topic": ..., "from": ..., "to": ..., "place": ...}.
        topic is one of:
        bus (when the next bus arrives or where a bus is), fare (how much a trip costs),
        news (announcements, schedules, advisories), lost (lost or left item),
        contact (hotline, office, hours, email), discount (student, senior, PWD),
        complaint (report bad service, overcharging, rude staff, reckless driving),
        ticket (status of a complaint ticket), urgent (accident, injury, crime, danger),
        hello (greeting only), about (asks who or what the helper or bot is, what kind of bot it is, or what it can do),
        thanks (thanking), howareyou (small talk such as how are you), joke (asks for a joke or something funny),
        whatIs (what ByahengPabama or this website is), howWorks (how arrival times are known or how accurate they are),
        free (whether it costs anything or needs an account or app), privacy (personal data, tracking, location),
        whoMade (who made or developed the system or the helper),
        guide (asks where something is on this website or how to use it: then set place),
        restricted (asks about admin, staff, Line Inspector, login or any staff-only page),
        offtopic (anything not about Pabama buses, fares, stops, announcements or complaints:
        weather, homework, other companies, general questions), or null if unsure.
        from and to are stop ids from this list, or null: {$list}.
        For bus, put the passenger's waiting stop in from and where they are going in to.
        For fare, from is where they get on and to is where they get off. If only one stop is named,
        put it in to (where they are going) unless they say they get on there (from, gikan, mula, galing).
        Match stop names loosely (Valencia City = Valencia, CDO or Cagayan = CDO Agora Terminal).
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

        return [
            'topic' => $topic,
            'from' => $topic ? $from : null,
            'to' => $topic && $to !== $from ? $to : null,
            'place' => $topic === 'guide' && in_array($data['place'] ?? null, self::PLACES, true) ? $data['place'] : null,
        ];
    }
}
