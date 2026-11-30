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

/// Emoji-style artwork shown on a product's home tile instead of its icon, by product code.
/// Transparent PNG, drawn whole in the middle of the tile. Add a file under
/// assets/images/products/ and a line here to give another product one.
String? productImage(String code) => switch (code) {
  'motor' => 'assets/images/products/motor.png',
  'marine_cargo' => 'assets/images/products/marine_cargo.png',
  _ => null,
};
