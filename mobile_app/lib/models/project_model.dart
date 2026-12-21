import 'user_model.dart';

class ProjectModel {
  final int id;
  final String name;
  final String? projectCode;
  final String? location;
  final String? region;
  final String? discipline;
  final String? status;
  final int? managerId;
  final UserSummary? manager;
  final bool managerIsCommercialDirector;

  const ProjectModel({
    required this.id,
    required this.name,
    this.projectCode,
    this.location,
    this.region,
    this.discipline,
    this.status,
    this.managerId,
    this.manager,
    this.managerIsCommercialDirector = false,
  });

  factory ProjectModel.fromJson(Map<String, dynamic> json) {
    final managerJson = json['manager'] as Map<String, dynamic>?;
    return ProjectModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] ?? '').toString(),
      projectCode: json['project_code']?.toString(),
      location: json['location']?.toString(),
      region: json['region']?.toString(),
      discipline: json['discipline']?.toString(),
      status: json['status']?.toString(),
      managerId: (json['manager_id'] as num?)?.toInt(),
      manager: managerJson != null ? UserSummary.fromJson(managerJson) : null,
      managerIsCommercialDirector: json['manager_is_commercial_director'] == true,
    );
  }

  String get displayLabel =>
      projectCode != null && projectCode!.isNotEmpty ? '$name ($projectCode)' : name;
}

class CityModel {
  final String name;
  final String? region;

  const CityModel({
    required this.name,
    this.region,
  });

  factory CityModel.fromJson(Map<String, dynamic> json) {
    return CityModel(
      name: (json['name'] ?? '').toString(),
      region: json['region']?.toString(),
    );
  }
}
