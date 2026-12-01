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
  // From the website's Home (lang/fil.json, lang/ceb.json).
  "Where's the bus? Now you'll know.": {'fil': "Nasaan na ang bus? Malalaman mo na.", 'ceb': "Asa na ang bus? Mahibal-an na nimo karon."},
  "See where each Pabama bus was last seen, and about when it reaches your stop.": {'fil': "Tingnan kung saan huling nakita ang bawat bus ng Pabama, at mga anong oras ito darating sa hintuan mo.", 'ceb': "Tan-awa kung asa kataposang nakita ang matag bus sa Pabama, ug mga unsang orasa kini moabot sa imong hunonganan."},
  "Don't rush. Your bus is still two towns away.": {'fil': "Huwag magmadali. Dalawang bayan pa ang layo ng bus mo.", 'ceb': "Ayaw pagdali. Duha pa ka lungsod ang layo sa imong bus."},
  "Check before you leave the house, so you wait at home and not by the road.": {'fil': "Tingnan muna bago umalis ng bahay, para sa bahay ka maghintay at hindi sa tabi ng daan.", 'ceb': "I-check una ka mogawas sa balay, aron sa balay ka maghulat ug dili sa daplin sa dalan."},
  "Less waiting by the road. More time at home.": {'fil': "Bawas hintay sa daan. Dagdag oras sa bahay.", 'ceb': "Gamay ra nga hulat sa dalan. Dugay sa balay."},
  "Pick your stop and see which buses are coming, rain or shine.": {'fil': "Piliin ang hintuan mo at tingnan kung aling mga bus ang parating, umulan man o umaraw.", 'ceb': "Pilia ang imong hunonganan ug tan-awa kung unsang mga bus ang padulong, init man o ulan."},
  "Late for class? Check the bus first.": {'fil': "Late na sa klase? Tingnan muna ang bus.", 'ceb': "Late na sa klase? I-check una ang bus."},
  "Arrival times and the student fare, in one look.": {'fil': "Oras ng dating at pamasahe ng estudyante, sa isang tingin.", 'ceb': "Oras sa pag-abot ug plete sa estudyante, makita dayon."},
  "Going home this weekend? Know your ride and your fare.": {'fil': "Uuwi ngayong weekend? Alamin ang masasakyan at pamasahe mo.", 'ceb': "Mouli ka karong weekend? Hibaloi ang imong sakyan ug plete."},
  "Regular, student, senior and PWD fares, worked out from LTFRB rates.": {'fil': "Pamasahe para sa regular, estudyante, senior at PWD, kinuwenta mula sa singil ng LTFRB.", 'ceb': "Plete sa regular, estudyante, senior ug PWD, gikuwenta gikan sa rate sa LTFRB."},
  "Tell them what time to pick you up.": {'fil': "Sabihin sa susundo kung anong oras ka darating.", 'ceb': "Sultihi sila kung unsang orasa ka sugaton."},
  "See about when your bus reaches your stop, then message whoever is fetching you.": {'fil': "Tingnan kung mga anong oras darating ang bus sa hintuan mo, tapos i-message ang susundo sa iyo.", 'ceb': "Tan-awa kung mga unsang orasa moabot ang bus sa imong hunonganan, dayon i-message ang mosugat nimo."},
  "On the road now": {'fil': "Nasa daan ngayon", 'ceb': "Nagbiyahe karon"},
  "Latest report": {'fil': "Pinakabagong ulat", 'ceb': "Pinakabag-ong report"},
  "Fares from": {'fil': "Pamasahe mula", 'ceb': "Plete sugod sa"},
  "Free to use": {'fil': "Libre gamitin", 'ceb': "Libre gamiton"},
  "Or tap the bus.": {'fil': "O i-tap ang bus.", 'ceb': "O i-tap ang bus."},
  "A Pabama double-decker bus": {'fil': "Double-decker na bus ng Pabama", 'ceb': "Usa ka double-decker nga bus sa Pabama"},
  "Check the fare": {'fil': "Alamin ang pamasahe", 'ceb': "Tan-awa ang plete"},
  "Change": {'fil': "Palitan", 'ceb': "Ilisan"},
  ':count buses': {'fil': ':count bus', 'ceb': ':count ka bus'},
  ':count bus': {'fil': ':count bus', 'ceb': ':count ka bus'},
  // new: written for the app, please check
  'No sign-up needed': {'fil': 'Walang sign-up', 'ceb': 'Walay sign-up'},
  'Bus :number': {'fil': 'Bus :number', 'ceb': 'Bus :number'},
  'Dark theme': {'fil': 'Dark na tema', 'ceb': 'Dark nga theme'},
  'Buses on this route': {'fil': 'Mga bus sa rutang ito', 'ceb': 'Mga bus niining rutaha'},
  // The route map (website's lang files).
  "Full route": {'fil': "Buong ruta", 'ceb': "Tibuok ruta"},
  "Tap a bus or a stop for details.": {'fil': "I-tap ang bus o hintuan para sa detalye.", 'ceb': "I-tap ang bus o hunonganan para sa detalye."},
  "Tap a stop to zoom in.": {'fil': "I-tap ang hintuan para mag-zoom.", 'ceb': "I-tap ang hunonganan aron mo-zoom."},
  "Show buses coming here": {'fil': "Ipakita ang mga bus na papunta rito", 'ceb': "Ipakita ang mga bus nga padulong diri"},
  "Buses last reported here": {'fil': "Mga bus na huling na-report dito", 'ceb': "Mga bus nga katapusang na-report diri"},
  "No bus reported here yet.": {'fil': "Wala pang bus na na-report dito.", 'ceb': "Wala pay bus nga na-report diri."},
  "Bus positions between checkpoints are estimates.": {'fil': "Tantiya lang ang puwesto ng bus sa pagitan ng mga checkpoint.", 'ceb': "Banabana lang ang posisyon sa bus taliwala sa mga checkpoint."},
  "Next bus: :bus": {'fil': "Susunod na bus: :bus", 'ceb': "Sunod nga bus: :bus"},
  "Last seen at :stop, :ago": {'fil': "Huling nakita sa :stop, :ago", 'ceb': "Katapusang nakita sa :stop, :ago"},
  "No bus is coming to your stop yet.": {'fil': "Wala pang bus na papunta sa iyong hintuan.", 'ceb': "Wala pay bus nga padulong sa imong hunonganan."},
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
