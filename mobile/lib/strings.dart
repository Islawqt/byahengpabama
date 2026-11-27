/// The app's words in English, Tagalog (fil) and Bisaya (ceb). Most come
/// from the website's lang/fil.json and lang/ceb.json; the ones marked
/// "new" were written for the app and should be checked by a native speaker.
/// Bus statuses, arrival times and news come from the server already
/// translated (the API's ?lang=).
const Map<String, Map<String, String>> _words = {
  'Home': {'fil': 'Home', 'ceb': 'Home'},
  'Track a bus': {'fil': 'I-track ang bus', 'ceb': 'I-track ang bus'},
  'Fares': {'fil': 'Pamasahe', 'ceb': 'Plete'},
  'News': {'fil': 'Balita', 'ceb': 'Balita'},
  'Direction': {'fil': 'Direksyon', 'ceb': 'Direksyon'},
  "I'm waiting at": {'fil': 'Naghihintay ako sa', 'ceb': 'Naghulat ko sa'},
  'Bus type': {'fil': 'Uri ng bus', 'ceb': 'Klase sa bus'},
  'All': {'fil': 'Lahat', 'ceb': 'Tanan'},
  'Aircon': {'fil': 'Aircon', 'ceb': 'Aircon'},
  'Ordinary': {'fil': 'Ordinaryo', 'ceb': 'Ordinary'},
  'Choose your stop': {'fil': 'Piliin ang hintuan mo', 'ceb': 'Pilia ang imong hunonganan'},
  'Buses coming to :stop': {'fil': 'Mga bus na papunta sa :stop', 'ceb': 'Mga bus padulong sa :stop'},
  'Next bus': {'fil': 'Susunod na bus', 'ceb': 'Sunod nga bus'},
  'Last seen at :stop': {'fil': 'Huling nakita sa :stop', 'ceb': 'Kataposang nakita sa :stop'},
  'No buses on their way yet': {'fil': 'Wala pang bus na papunta', 'ceb': 'Wala pay bus nga padulong'},
  'Fare calculator': {'fil': 'Pang-kuwenta ng pamasahe', 'ceb': 'Fare calculator'},
  'Where will you get on?': {'fil': 'Saan ka sasakay?', 'ceb': 'Asa ka musakay?'},
  'Where will you get off?': {'fil': 'Saan ka bababa?', 'ceb': 'Asa ka manaog?'},
  'Student, senior or PWD': {'fil': 'Estudyante, senior o PWD', 'ceb': 'Estudyante, senior o PWD'},
  'Ordinary bus': {'fil': 'Ordinaryong bus', 'ceb': 'Ordinary nga bus'},
  'Aircon bus': {'fil': 'Aircon na bus', 'ceb': 'Aircon nga bus'},
  'Pinned': {'fil': 'Naka-pin', 'ceb': 'Naka-pin'},
  'Latest': {'fil': 'Pinakabago', 'ceb': 'Pinakabag-o'},
  'Good morning!': {'fil': 'Magandang umaga!', 'ceb': 'Maayong buntag!'},
  'Good afternoon!': {'fil': 'Magandang hapon!', 'ceb': 'Maayong hapon!'},
  'Good evening!': {'fil': 'Magandang gabi!', 'ceb': 'Maayong gabii!'},
  'Where are you headed today?': {'fil': 'Saan ang biyahe mo ngayon?', 'ceb': 'Asa ka padulong karon?'},
  'Updated :time': {'fil': 'Na-update :time', 'ceb': 'Na-update :time'},
  'Language': {'fil': 'Wika', 'ceb': 'Pinulongan'},
  'Along the route': {'fil': 'Sa kahabaan ng ruta', 'ceb': 'Sa dalan'},
  'You are here': {'fil': 'Nandito ka', 'ceb': 'Naa ka diri'},
  'Read more': {'fil': 'Basahin pa', 'ceb': 'Basaha pa'},
  'about :km km': {'fil': 'mga :km km', 'ceb': 'mga :km km'},
  'Advisories, schedule changes and news from Pabama.': {
    'fil': 'Mga abiso, pagbabago sa iskedyul at balita mula sa Pabama.',
    'ceb': 'Mga abiso, kausaban sa schedule, ug balita gikan sa Pabama.',
  },
  'Work out your fare before you ride. Students, senior citizens and PWDs get 20% off.': {
    'fil': 'Alamin ang pamasahe bago sumakay. May 20% discount ang mga estudyante, senior citizen, at PWD.',
    'ceb': 'Kuwentaha ang imong plete una ka musakay. Ang estudyante, senior citizen ug PWD naay 20% nga discount.',
  },
  // new: written for the app, please check
  'Try again': {'fil': 'Subukan ulit', 'ceb': 'Sulayi pag-usab'},
  'No connection. Showing what was saved at :time.': {
    'fil': 'Walang koneksyon. Ipinapakita ang na-save noong :time.',
    'ceb': 'Walay koneksyon. Gipakita ang na-save sa :time.',
  },
  "Can't load this right now. Check your signal.": {
    'fil': 'Hindi ma-load ngayon. Tingnan ang signal mo.',
    'ceb': 'Dili ma-load karon. Tan-awa ang imong signal.',
  },
  'Settings': {'fil': 'Mga setting', 'ceb': 'Mga setting'},
  'Theme': {'fil': 'Tema', 'ceb': 'Theme'},
  'Same as phone': {'fil': 'Kapareho ng telepono', 'ceb': 'Pareho sa telepono'},
  'Light': {'fil': 'Maliwanag', 'ceb': 'Hayag'},
  'Dark': {'fil': 'Madilim', 'ceb': 'Ngitngit'},
  'Your stop': {'fil': 'Hintuan mo', 'ceb': 'Imong hunonganan'},
  'Pick your stop to see the next buses.': {
    'fil': 'Piliin ang hintuan mo para makita ang susunod na bus.',
    'ceb': 'Pilia ang imong hunonganan aron makita ang sunod nga bus.',
  },
  'Pull down to refresh': {'fil': 'Hilahin pababa para mag-refresh', 'ceb': 'Ibira paubos aron ma-refresh'},
  'Swap stops': {'fil': 'Pagpalitin ang hintuan', 'ceb': 'Ilisi ang hunonganan'},
  'Choose a stop further along the route.': {
    'fil': 'Pumili ng hintuan na mas malayo sa ruta.',
    'ceb': 'Pili og hunonganan nga mas layo sa ruta.',
  },
  'No news right now.': {'fil': 'Walang balita ngayon.', 'ceb': 'Walay balita karon.'},
  'Demo data: bus times are samples.': {
    'fil': 'Demo data: halimbawa lang ang oras ng bus.',
    'ceb': 'Demo data: pananglitan lang ang oras sa bus.',
  },
};

const languages = {'en': 'English', 'fil': 'Tagalog', 'ceb': 'Bisaya'};

/// The word in the given language, with :placeholders filled in.
String tr(String lang, String key, [Map<String, String> fill = const {}]) {
  var text = (lang == 'en' ? null : _words[key]?[lang]) ?? key;
  fill.forEach((k, v) => text = text.replaceAll(':$k', v));
  return text;
}

/// "3:05 PM" without extra packages.
String clock(DateTime t) {
  final h = t.hour % 12 == 0 ? 12 : t.hour % 12;
  final m = t.minute.toString().padLeft(2, '0');
  return '$h:$m ${t.hour < 12 ? 'AM' : 'PM'}';
}

String peso(num value) => '₱${value.toStringAsFixed(2)}';
