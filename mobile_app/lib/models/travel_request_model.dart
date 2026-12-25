import 'project_model.dart';
import 'user_model.dart';

class TravelRequestModel {
  final int id;
  final String origin;
  final String destination;
  final int passengerCount;
  final List<String> additionalPassengers;
  final List<String> allPassengerNames;
  final String primaryTravelerName;
  final String flightType;
  final String travelDate;
  final String? returnDate;
  final String purpose;
  final String? remarks;
  final String status;
  final String? rejectionReason;
  final bool isOnBehalf;
  final String? bookingCategory;
  final String? bookingCategoryLabel;
  final String? travelerName;
  final String? travelerDepartment;
  final String? phoneNumber;
  final String? pmApprovedAt;
  final String? hodApprovedAt;
  final String? archivedAt;
  final String? createdAt;
  final ProjectModel? project;
  final AppUser? user;
  final UserSummary? pm;
  final UserSummary? hod;
  final UserSummary? archivedBy;
  final bool canEdit;
  final bool canDelete;
  final bool canApprove;
  final bool canReject;

  const TravelRequestModel({
    required this.id,
    required this.origin,
    required this.destination,
    required this.passengerCount,
    required this.additionalPassengers,
    required this.allPassengerNames,
    required this.primaryTravelerName,
    required this.flightType,
    required this.travelDate,
    this.returnDate,
    required this.purpose,
    this.remarks,
    required this.status,
    this.rejectionReason,
    required this.isOnBehalf,
    this.bookingCategory,
    this.bookingCategoryLabel,
    this.travelerName,
    this.travelerDepartment,
    this.phoneNumber,
    this.pmApprovedAt,
    this.hodApprovedAt,
    this.archivedAt,
    this.createdAt,
    this.project,
    this.user,
    this.pm,
    this.hod,
    this.archivedBy,
    required this.canEdit,
    required this.canDelete,
    required this.canApprove,
    required this.canReject,
  });

  factory TravelRequestModel.fromJson(Map<String, dynamic> json) {
    final userJson = json['user'] as Map<String, dynamic>?;
    final projectJson = json['project'] as Map<String, dynamic>?;
    final pmJson = json['pm'] as Map<String, dynamic>?;
    final hodJson = json['hod'] as Map<String, dynamic>?;
    final archivedByJson = json['archived_by'] as Map<String, dynamic>?;

    final parsedUser = userJson != null ? AppUser.fromJson(userJson) : null;
    final traveler = json['traveler_name']?.toString();
    final isBehalf = json['is_on_behalf'] == true;
    final primaryName = (json['primary_traveler_name'] ??
            (isBehalf && traveler != null && traveler.isNotEmpty ? traveler : parsedUser?.name) ??
            'Unknown')
        .toString();

    return TravelRequestModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      origin: (json['origin'] ?? '').toString(),
      destination: (json['destination'] ?? '').toString(),
      passengerCount: (json['passenger_count'] as num?)?.toInt() ?? 1,
      additionalPassengers: (json['additional_passengers'] as List<dynamic>? ?? const [])
          .map((e) => e.toString())
          .toList(),
      allPassengerNames: (json['all_passenger_names'] as List<dynamic>? ?? const [])
          .map((e) => e.toString())
          .toList(),
      primaryTravelerName: primaryName,
      flightType: (json['flight_type'] ?? 'national').toString(),
      travelDate: (json['travel_date'] ?? '').toString(),
      returnDate: json['return_date']?.toString(),
      purpose: (json['purpose'] ?? '').toString(),
      remarks: json['remarks']?.toString(),
      status: (json['status'] ?? 'pending_pm').toString(),
      rejectionReason: json['rejection_reason']?.toString(),
      isOnBehalf: isBehalf,
      bookingCategory: json['booking_category']?.toString(),
      bookingCategoryLabel: json['booking_category_label']?.toString(),
      travelerName: traveler,
      travelerDepartment: json['traveler_department']?.toString(),
      phoneNumber: json['phone_number']?.toString(),
      pmApprovedAt: json['pm_approved_at']?.toString(),
      hodApprovedAt: json['hod_approved_at']?.toString(),
      archivedAt: json['archived_at']?.toString(),
      createdAt: json['created_at']?.toString(),
      project: projectJson != null ? ProjectModel.fromJson(projectJson) : null,
      user: parsedUser,
      pm: pmJson != null ? UserSummary.fromJson(pmJson) : null,
      hod: hodJson != null ? UserSummary.fromJson(hodJson) : null,
      archivedBy: archivedByJson != null ? UserSummary.fromJson(archivedByJson) : null,
      canEdit: json['can_edit'] == true,
      canDelete: json['can_delete'] == true,
      canApprove: json['can_approve'] == true,
      canReject: json['can_reject'] == true,
    );
  }

  bool get isArchived => archivedAt != null && archivedAt!.isNotEmpty;
  bool get isInternational => flightType == 'international';
  bool get isPending =>
      status == 'pending_pm' ||
      status == 'pending_commercial' ||
      status == 'pending_hod' ||
      status == 'pending_ceo';
}
