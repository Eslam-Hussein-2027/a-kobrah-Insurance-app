import 'package:flutter/material.dart';

/// Maps the catalog's icon keys (config/products.php) to app icons.
IconData productIcon(String key) => switch (key) {
  'car' => Icons.directions_car_outlined,
  'luggage' => Icons.luggage_outlined,
  'card' => Icons.badge_outlined,
  'worker' => Icons.engineering_outlined,
  'stethoscope' => Icons.medical_services_outlined,
  'health' => Icons.health_and_safety_outlined,
  'heart' => Icons.monitor_heart_outlined,
  'hospital' => Icons.local_hospital_outlined,
  _ => Icons.shield_outlined,
};

/// Line icon drawn for a home card, by product or card code: a PNG mask the app colours
/// (sources and renderer in tool/icons/products/). Others use [productIcon].
String? productLineIcon(String code) => switch (code) {
  'motor' => 'assets/images/products/motor.png',
  'unified_motor' => 'assets/images/products/motor.png',
  'travel' => 'assets/images/products/travel.png',
  'health' => 'assets/images/products/health.png',
  _ => null,
};
