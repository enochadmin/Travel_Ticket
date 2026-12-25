class AppNotificationModel {
  final String id;
  final String type;
  final int? ticketId;
  final String? destination;
  final String message;
  final String? readAt;
  final String? createdAt;

  const AppNotificationModel({
    required this.id,
    required this.type,
    this.ticketId,
    this.destination,
    required this.message,
    this.readAt,
    this.createdAt,
  });

  factory AppNotificationModel.fromJson(Map<String, dynamic> json) {
    return AppNotificationModel(
      id: (json['id'] ?? '').toString(),
      type: (json['type'] ?? 'info').toString(),
      ticketId: (json['ticket_id'] as num?)?.toInt(),
      destination: json['destination']?.toString(),
      message: (json['message'] ?? '').toString(),
      readAt: json['read_at']?.toString(),
      createdAt: json['created_at']?.toString(),
    );
  }

  bool get isUnread => readAt == null || readAt!.isEmpty;
}
