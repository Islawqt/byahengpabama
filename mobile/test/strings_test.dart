import 'package:byahengpabama/strings.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('words come in the chosen language with placeholders filled', () {
    expect(tr('en', 'Buses coming to :stop', {'stop': 'Valencia'}), 'Buses coming to Valencia');
    expect(tr('ceb', 'Buses coming to :stop', {'stop': 'Valencia'}), 'Mga bus padulong sa Valencia');
    expect(tr('fil', 'Something not translated'), 'Something not translated');
  });

  test('times and pesos read the Filipino way', () {
    expect(clock(DateTime(2026, 11, 27, 15, 5)), '3:05 PM');
    expect(clock(DateTime(2026, 11, 27, 0, 30)), '12:30 AM');
    expect(peso(392.6), '₱392.60');
  });
}
