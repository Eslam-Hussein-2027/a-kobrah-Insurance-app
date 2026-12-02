import 'package:flutter/material.dart';

/// Maps the catalog's icon keys (config/products.php) to app icons.
IconData productIcon(String key) => switch (key) {
  'car' => Icons.directions_car_outlined,
  'luggage' => Icons.luggage_outlined,
  'card' => Icons.badge_outlined,
  'worker' => Icons.engineering_outlined,
  'stethoscope' => Icons.medical_services_outlined,
  'ship' => Icons.directions_boat_outlined,
  _ => Icons.shield_outlined,
};

/// Line icon drawn for a product's home card, by product code: a PNG mask the app colours
/// (sources and renderer in tool/icons/products/). Products without one use [productIcon].
String? productLineIcon(String code) => switch (code) {
  'motor' => 'assets/images/products/motor.png',
  'travel' => 'assets/images/products/travel.png',
  'marine_cargo' => 'assets/images/products/marine_cargo.png',
  _ => null,
};
