import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_client.dart';
import '../../core/locale_controller.dart';
import '../../shared/formatters.dart';
import '../policies/models.dart';
import 'travel_models.dart';

class TravelRepository {
  TravelRepository(this._api);

  final ApiClient _api;

  Future<TravelOptions> options() async => TravelOptions.fromJson((await _api.get('/travel/options'))['data'] as Json);

  /// The calculator: each traveller's price by date of birth (the travel partner's when it is linked).
  Future<TravelEstimate> estimate({required String zone, required int days, required List<DateTime> birthDates}) async {
    final body = await _api.post(
      '/travel/estimate',
      data: {
        'zone': zone,
        'days': days,
        'birth_dates': [for (final date in birthDates) isoDate(date)],
      },
    );
    return TravelEstimate.fromJson(body['data'] as Json);
  }

  /// The price for these travellers and dates (the travel partner's when it is linked).
  Future<TravelPrice> price(TravelSelection selection) async =>
      TravelPrice.fromJson((await _api.post('/travel/price', data: _trip(selection)))['data'] as Json);

  /// Creates a PENDING_PAYMENT travel policy; payment continues on the policy screen.
  Future<Policy> buy(TravelSelection selection) async {
    final body = await _api.post('/policies/travel', data: _trip(selection));
    return Policy.fromJson(body['data'] as Json);
  }

  Map<String, dynamic> _trip(TravelSelection selection) => {
    'zone': selection.zone.value,
    'days': selection.duration.days,
    'start_date': isoDate(selection.startDate),
    'person_ids': [for (final person in selection.travellers) person.id],
  };
}

final travelRepositoryProvider = Provider<TravelRepository>((ref) => TravelRepository(ref.watch(apiClientProvider)));

/// Price of one selection on the review step (kept while the screen is open).
final travelPriceProvider = FutureProvider.autoDispose.family<TravelPrice, TravelSelection>(
  (ref, selection) => ref.watch(travelRepositoryProvider).price(selection),
);

final travelOptionsProvider = FutureProvider<TravelOptions>((ref) {
  ref.watch(localeProvider);
  return ref.watch(travelRepositoryProvider).options();
});
