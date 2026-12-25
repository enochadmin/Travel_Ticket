import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../core/theme/app_theme.dart';
import '../../models/project_model.dart';
import '../../models/travel_request_model.dart';
import '../../services/api_client.dart';
import '../../services/auth_session.dart';

class TicketFormScreen extends StatefulWidget {
  final AuthSession session;
  final TravelRequestModel? existing;

  const TicketFormScreen({
    super.key,
    required this.session,
    this.existing,
  });

  @override
  State<TicketFormScreen> createState() => _TicketFormScreenState();
}

class _TicketFormScreenState extends State<TicketFormScreen> {
  final _formKey = GlobalKey<FormState>();
  final _travelerNameController = TextEditingController();
  final _travelerDeptController = TextEditingController();
  final _phoneController = TextEditingController();
  final _purposeController = TextEditingController();
  final _remarksController = TextEditingController();
  final List<TextEditingController> _extraPassengerControllers = [];

  bool _loadingMeta = true;
  bool _submitting = false;
  String? _loadError;
  String? _submitError;

  List<ProjectModel> _projects = const [];
  List<CityModel> _cities = const [];

  bool _isOnBehalf = false;
  int? _selectedProjectId;
  String? _originCity;
  String? _destinationCity;
  String _flightType = 'national';
  DateTime? _travelDate;
  DateTime? _returnDate;
  int _passengerCount = 1;

  bool get _isEditing => widget.existing != null;

  @override
  void initState() {
    super.initState();
    _initFromExisting();
    _loadMetadata();
  }

  void _initFromExisting() {
    final t = widget.existing;
    if (t != null) {
      _isOnBehalf = t.isOnBehalf;
      _travelerNameController.text = t.travelerName ?? '';
      _travelerDeptController.text = t.travelerDepartment ?? '';
      _phoneController.text = t.phoneNumber ?? widget.session.cachedPhone ?? '';
      _selectedProjectId = t.project?.id;
      _originCity = t.origin;
      _destinationCity = t.destination;
      _flightType = t.flightType;
      _travelDate = DateTime.tryParse(t.travelDate);
      _returnDate = t.returnDate != null ? DateTime.tryParse(t.returnDate!) : null;
      _passengerCount = t.passengerCount.clamp(1, 50);
      _purposeController.text = t.purpose;
      _remarksController.text = t.remarks ?? '';
      _syncExtraPassengerControllers(initialNames: t.additionalPassengers);
    } else {
      _phoneController.text = widget.session.cachedPhone ?? widget.session.user?.phone ?? '';
    }
  }

  @override
  void dispose() {
    _travelerNameController.dispose();
    _travelerDeptController.dispose();
    _phoneController.dispose();
    _purposeController.dispose();
    _remarksController.dispose();
    for (final c in _extraPassengerControllers) {
      c.dispose();
    }
    super.dispose();
  }

  void _syncExtraPassengerControllers({List<String>? initialNames}) {
    final needed = (_passengerCount - 1).clamp(0, 49);
    while (_extraPassengerControllers.length < needed) {
      final index = _extraPassengerControllers.length;
      final text = (initialNames != null && index < initialNames.length) ? initialNames[index] : '';
      _extraPassengerControllers.add(TextEditingController(text: text));
    }
    while (_extraPassengerControllers.length > needed) {
      _extraPassengerControllers.removeLast().dispose();
    }
  }

  Future<void> _loadMetadata() async {
    setState(() {
      _loadingMeta = true;
      _loadError = null;
    });
    try {
      final results = await Future.wait([
        widget.session.api.fetchProjects(),
        widget.session.api.fetchCities(),
      ]);
      if (!mounted) return;
      final projects = results[0] as List<ProjectModel>;
      final cities = results[1] as List<CityModel>;

      setState(() {
        _projects = projects;
        _cities = cities;
        if (_selectedProjectId != null && !projects.any((p) => p.id == _selectedProjectId)) {
          _selectedProjectId = null;
        }
        if (_selectedProjectId == null && projects.length == 1) {
          _selectedProjectId = projects.first.id;
        }
        _loadingMeta = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _loadError = e.message;
        _loadingMeta = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _loadError = 'Failed to load projects and cities: $e';
        _loadingMeta = false;
      });
    }
  }

  Future<void> _pickCity({required bool isOrigin}) async {
    final selected = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      builder: (context) => _CityPickerSheet(
        title: isOrigin ? 'Select Origin City' : 'Select Destination City',
        cities: _cities,
        currentSelection: isOrigin ? _originCity : _destinationCity,
      ),
    );
    if (selected != null) {
      setState(() {
        if (isOrigin) {
          _originCity = selected;
        } else {
          _destinationCity = selected;
        }
      });
    }
  }

  Future<void> _pickDate({required bool isReturn}) async {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final initial = isReturn
        ? (_returnDate ?? _travelDate ?? today)
        : (_travelDate ?? today);
    final first = isReturn ? (_travelDate ?? today) : today.subtract(const Duration(days: 30));

    final picked = await showDatePicker(
      context: context,
      initialDate: initial.isBefore(first) ? first : initial,
      firstDate: first,
      lastDate: today.add(const Duration(days: 730)),
    );

    if (picked != null) {
      setState(() {
        if (isReturn) {
          _returnDate = picked;
        } else {
          _travelDate = picked;
          if (_returnDate != null && _returnDate!.isBefore(picked)) {
            _returnDate = null;
          }
        }
      });
    }
  }

  Future<void> _submit() async {
    setState(() => _submitError = null);

    if (!_formKey.currentState!.validate()) return;
    if (_selectedProjectId == null) {
      setState(() => _submitError = 'Please select a project.');
      return;
    }
    if (_originCity == null || _originCity!.isEmpty) {
      setState(() => _submitError = 'Please select an origin city.');
      return;
    }
    if (_destinationCity == null || _destinationCity!.isEmpty) {
      setState(() => _submitError = 'Please select a destination city.');
      return;
    }
    if (_travelDate == null) {
      setState(() => _submitError = 'Please select a travel date.');
      return;
    }

    final fmt = DateFormat('yyyy-MM-dd');
    final payload = <String, dynamic>{
      'project_id': _selectedProjectId,
      'is_on_behalf': _isOnBehalf,
      'traveler_name': _isOnBehalf ? _travelerNameController.text.trim() : null,
      'traveler_department': _isOnBehalf && _travelerDeptController.text.trim().isNotEmpty
          ? _travelerDeptController.text.trim()
          : null,
      'phone_number': _phoneController.text.trim(),
      'origin': _originCity,
      'destination': _destinationCity,
      'passenger_count': _passengerCount,
      'flight_type': _flightType,
      'travel_date': fmt.format(_travelDate!),
      'return_date': _returnDate != null ? fmt.format(_returnDate!) : null,
      'purpose': _purposeController.text.trim(),
      'remarks': _remarksController.text.trim().isEmpty ? null : _remarksController.text.trim(),
    };

    if (_passengerCount > 1) {
      payload['additional_passengers'] =
          _extraPassengerControllers.map((c) => c.text.trim()).toList();
    }

    setState(() => _submitting = true);

    try {
      final result = _isEditing
          ? await widget.session.api.updateTravelRequest(widget.existing!.id, payload)
          : await widget.session.api.createTravelRequest(payload);

      await widget.session.saveCachedPhone(_phoneController.text.trim());

      if (!mounted) return;
      Navigator.pop(context, result);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _submitError = e.message);
    } catch (e) {
      if (!mounted) return;
      setState(() => _submitError = 'Submission failed: $e');
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final dateFmt = DateFormat('MMM dd, yyyy');

    return Scaffold(
      appBar: AppBar(
        title: Text(_isEditing ? 'Edit Request #${widget.existing!.id}' : 'New Travel Request'),
      ),
      body: _loadingMeta
          ? const Center(child: CircularProgressIndicator())
          : _loadError != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_loadError!, textAlign: TextAlign.center),
                        const SizedBox(height: 12),
                        ElevatedButton(
                          onPressed: _loadMetadata,
                          child: const Text('Retry'),
                        ),
                      ],
                    ),
                  ),
                )
              : _projects.isEmpty
                  ? const Center(
                      child: Padding(
                        padding: EdgeInsets.all(24),
                        child: Text(
                          'You are not assigned to any project yet. Please contact an administrator.',
                          textAlign: TextAlign.center,
                        ),
                      ),
                    )
                  : Form(
                      key: _formKey,
                      child: SingleChildScrollView(
                        padding: const EdgeInsets.fromLTRB(16, 16, 16, 36),
                        child: Center(
                          child: ConstrainedBox(
                            constraints: const BoxConstraints(maxWidth: 760),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                          if (_submitError != null) ...[
                            Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: EecColors.rose.withValues(alpha: 0.12),
                                borderRadius: BorderRadius.circular(12),
                                border: Border.all(color: EecColors.rose.withValues(alpha: 0.4)),
                              ),
                              child: Text(
                                _submitError!,
                                style: const TextStyle(
                                  color: EecColors.rose,
                                  fontWeight: FontWeight.w600,
                                  fontSize: 13,
                                ),
                              ),
                            ),
                            const SizedBox(height: 14),
                          ],
                          _SectionCard(
                            step: '1',
                            title: 'Who is traveling?',
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    Expanded(
                                      child: _BookingModeOption(
                                        selected: !_isOnBehalf,
                                        icon: Icons.person_outline,
                                        title: 'For Myself',
                                        subtitle: widget.session.user?.name ?? 'Your profile',
                                        accent: EecColors.deepTeal,
                                        onTap: () => setState(() => _isOnBehalf = false),
                                      ),
                                    ),
                                    const SizedBox(width: 10),
                                    Expanded(
                                      child: _BookingModeOption(
                                        selected: _isOnBehalf,
                                        icon: Icons.groups_outlined,
                                        title: 'On Behalf',
                                        subtitle: 'Colleague or guest',
                                        accent: EecColors.amber,
                                        onTap: () => setState(() => _isOnBehalf = true),
                                      ),
                                    ),
                                  ],
                                ),
                                if (_isOnBehalf) ...[
                                  const SizedBox(height: 14),
                                  TextFormField(
                                    controller: _travelerNameController,
                                    decoration: const InputDecoration(
                                      labelText: 'Traveler Full Name *',
                                      hintText: 'Full name including grandfather',
                                    ),
                                    validator: (value) {
                                      if (_isOnBehalf && (value == null || value.trim().isEmpty)) {
                                        return 'Traveler name is required for On Behalf tickets.';
                                      }
                                      return null;
                                    },
                                  ),
                                  const SizedBox(height: 12),
                                  TextFormField(
                                    controller: _travelerDeptController,
                                    decoration: const InputDecoration(
                                      labelText: 'Traveler Department (Optional)',
                                      hintText: 'e.g. Civil Engineering',
                                    ),
                                  ),
                                ],
                                const SizedBox(height: 14),
                                TextFormField(
                                  controller: _phoneController,
                                  keyboardType: TextInputType.phone,
                                  decoration: const InputDecoration(
                                    labelText: 'Contact Phone Number *',
                                    hintText: '+251 9XX XXX XXX',
                                    prefixIcon: Icon(Icons.phone_outlined),
                                  ),
                                  validator: (value) {
                                    if (value == null || value.trim().isEmpty) {
                                      return 'Phone number is required so Reception can reach the traveler.';
                                    }
                                    return null;
                                  },
                                ),
                                const SizedBox(height: 14),
                                DropdownButtonFormField<int>(
                                  initialValue: _selectedProjectId,
                                  isExpanded: true,
                                  decoration: const InputDecoration(
                                    labelText: 'Project / Department *',
                                    prefixIcon: Icon(Icons.apartment_outlined),
                                  ),
                                  items: _projects
                                      .map(
                                        (p) => DropdownMenuItem<int>(
                                          value: p.id,
                                          child: Text(
                                            p.displayLabel,
                                            overflow: TextOverflow.ellipsis,
                                          ),
                                        ),
                                      )
                                      .toList(),
                                  onChanged: (v) => setState(() => _selectedProjectId = v),
                                  validator: (v) => v == null ? 'Please select a project.' : null,
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(height: 14),
                          _SectionCard(
                            step: '2',
                            title: 'Route, Flight Type & Dates',
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                SegmentedButton<String>(
                                  segments: const [
                                    ButtonSegment(
                                      value: 'national',
                                      label: Text('National'),
                                      icon: Icon(Icons.flight_takeoff),
                                    ),
                                    ButtonSegment(
                                      value: 'international',
                                      label: Text('International'),
                                      icon: Icon(Icons.public),
                                    ),
                                  ],
                                  selected: {_flightType},
                                  onSelectionChanged: (set) {
                                    setState(() => _flightType = set.first);
                                  },
                                ),
                                if (_flightType == 'international') ...[
                                  const SizedBox(height: 8),
                                  Text(
                                    'International tickets require PM, Commercial Director, and CEO approval.',
                                    style: TextStyle(
                                      fontSize: 12,
                                      color: isDark ? EecColors.cyanBright : EecColors.deepTeal,
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ],
                                const SizedBox(height: 14),
                                _PickerTile(
                                  label: 'Origin City *',
                                  value: _originCity ?? 'Tap to choose origin',
                                  hasValue: _originCity != null,
                                  icon: Icons.flight_takeoff_outlined,
                                  onTap: () => _pickCity(isOrigin: true),
                                ),
                                const SizedBox(height: 10),
                                _PickerTile(
                                  label: 'Destination City *',
                                  value: _destinationCity ?? 'Tap to choose destination',
                                  hasValue: _destinationCity != null,
                                  icon: Icons.flight_land_outlined,
                                  onTap: () => _pickCity(isOrigin: false),
                                ),
                                const SizedBox(height: 12),
                                Row(
                                  children: [
                                    Expanded(
                                      child: _PickerTile(
                                        label: 'Travel Date *',
                                        value: _travelDate != null
                                            ? dateFmt.format(_travelDate!)
                                            : 'Select date',
                                        hasValue: _travelDate != null,
                                        icon: Icons.event_outlined,
                                        onTap: () => _pickDate(isReturn: false),
                                      ),
                                    ),
                                    const SizedBox(width: 10),
                                    Expanded(
                                      child: _PickerTile(
                                        label: 'Return Date',
                                        value: _returnDate != null
                                            ? dateFmt.format(_returnDate!)
                                            : 'One-way / optional',
                                        hasValue: _returnDate != null,
                                        icon: Icons.event_repeat_outlined,
                                        onTap: () => _pickDate(isReturn: true),
                                        onClear: _returnDate != null
                                            ? () => setState(() => _returnDate = null)
                                            : null,
                                      ),
                                    ),
                                  ],
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(height: 14),
                          _SectionCard(
                            step: '3',
                            title: 'Passengers & Purpose',
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    const Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          'Passenger Count',
                                          style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
                                        ),
                                        Text(
                                          'Primary traveler + additional passengers',
                                          style: TextStyle(fontSize: 12),
                                        ),
                                      ],
                                    ),
                                    Row(
                                      children: [
                                        IconButton.outlined(
                                          onPressed: _passengerCount > 1
                                              ? () {
                                                  setState(() {
                                                    _passengerCount--;
                                                    _syncExtraPassengerControllers();
                                                  });
                                                }
                                              : null,
                                          icon: const Icon(Icons.remove),
                                        ),
                                        Padding(
                                          padding: const EdgeInsets.symmetric(horizontal: 12),
                                          child: Text(
                                            '$_passengerCount',
                                            style: const TextStyle(
                                              fontSize: 18,
                                              fontWeight: FontWeight.w800,
                                            ),
                                          ),
                                        ),
                                        IconButton.outlined(
                                          onPressed: _passengerCount < 50
                                              ? () {
                                                  setState(() {
                                                    _passengerCount++;
                                                    _syncExtraPassengerControllers();
                                                  });
                                                }
                                              : null,
                                          icon: const Icon(Icons.add),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                                if (_extraPassengerControllers.isNotEmpty) ...[
                                  const SizedBox(height: 12),
                                  ...List.generate(_extraPassengerControllers.length, (i) {
                                    return Padding(
                                      padding: const EdgeInsets.only(bottom: 10),
                                      child: TextFormField(
                                        controller: _extraPassengerControllers[i],
                                        decoration: InputDecoration(
                                          labelText: 'Additional Passenger ${i + 1} Full Name *',
                                          hintText: 'Full name including grandfather',
                                        ),
                                        validator: (value) {
                                          if (value == null || value.trim().isEmpty) {
                                            return 'Enter full name for passenger ${i + 1}.';
                                          }
                                          return null;
                                        },
                                      ),
                                    );
                                  }),
                                ],
                                const SizedBox(height: 12),
                                TextFormField(
                                  controller: _purposeController,
                                  maxLines: 3,
                                  decoration: const InputDecoration(
                                    labelText: 'Purpose / Reason for Travel *',
                                    hintText: 'Describe the project task or meeting',
                                    alignLabelWithHint: true,
                                  ),
                                  validator: (value) {
                                    if (value == null || value.trim().isEmpty) {
                                      return 'Purpose is required.';
                                    }
                                    return null;
                                  },
                                ),
                                const SizedBox(height: 12),
                                TextFormField(
                                  controller: _remarksController,
                                  maxLines: 2,
                                  decoration: const InputDecoration(
                                    labelText: 'Remarks / Preferred Flight Time (Optional)',
                                    alignLabelWithHint: true,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(height: 20),
                          Align(
                            alignment: MediaQuery.of(context).size.width >= 600
                                ? Alignment.centerRight
                                : Alignment.center,
                            child: SizedBox(
                              width: MediaQuery.of(context).size.width >= 600
                                  ? 240
                                  : double.infinity,
                              child: ElevatedButton(
                                onPressed: _submitting ? null : _submit,
                                child: _submitting
                                    ? const SizedBox(
                                        width: 22,
                                        height: 22,
                                        child: CircularProgressIndicator(
                                          strokeWidth: 2.4,
                                          color: Colors.white,
                                        ),
                                      )
                                    : Text(_isEditing
                                        ? 'Update Travel Request'
                                        : 'Submit Travel Request'),
                              ),
                            ),
                          ),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ),
    );
  }
}

class _SectionCard extends StatelessWidget {
  final String step;
  final String title;
  final Widget child;

  const _SectionCard({
    required this.step,
    required this.title,
    required this.child,
  });

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  width: 26,
                  height: 26,
                  alignment: Alignment.center,
                  decoration: BoxDecoration(
                    gradient: const LinearGradient(
                      colors: [EecColors.deepTealDark, EecColors.cyanPrimary],
                    ),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    step,
                    style: const TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.w800,
                      fontSize: 13,
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Text(
                  title,
                  style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800),
                ),
              ],
            ),
            const SizedBox(height: 14),
            child,
          ],
        ),
      ),
    );
  }
}

class _BookingModeOption extends StatelessWidget {
  final bool selected;
  final IconData icon;
  final String title;
  final String subtitle;
  final Color accent;
  final VoidCallback onTap;

  const _BookingModeOption({
    required this.selected,
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.accent,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(12),
          color: selected ? accent.withValues(alpha: isDark ? 0.2 : 0.08) : null,
          border: Border.all(
            color: selected ? accent : (isDark ? EecColors.darkBorder : EecColors.lightBorder),
            width: selected ? 1.8 : 1,
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(icon, size: 22, color: selected ? accent : null),
            const SizedBox(height: 8),
            Text(title, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5)),
            const SizedBox(height: 2),
            Text(
              subtitle,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: 11.5,
                color: isDark ? EecColors.darkMuted : EecColors.lightMuted,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _PickerTile extends StatelessWidget {
  final String label;
  final String value;
  final bool hasValue;
  final IconData icon;
  final VoidCallback onTap;
  final VoidCallback? onClear;

  const _PickerTile({
    required this.label,
    required this.value,
    required this.hasValue,
    required this.icon,
    required this.onTap,
    this.onClear,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: isDark ? EecColors.darkBorder : EecColors.lightBorder),
        ),
        child: Row(
          children: [
            Icon(icon, size: 20, color: hasValue ? EecColors.cyanPrimary : null),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    label,
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                      color: isDark ? EecColors.darkMuted : EecColors.lightMuted,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    value,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 14,
                      fontWeight: hasValue ? FontWeight.w700 : FontWeight.w400,
                      color: hasValue ? null : (isDark ? EecColors.darkMuted : EecColors.lightMuted),
                    ),
                  ),
                ],
              ),
            ),
            if (onClear != null)
              IconButton(
                visualDensity: VisualDensity.compact,
                onPressed: onClear,
                icon: const Icon(Icons.close, size: 18),
              )
            else
              const Icon(Icons.chevron_right, size: 20),
          ],
        ),
      ),
    );
  }
}

class _CityPickerSheet extends StatefulWidget {
  final String title;
  final List<CityModel> cities;
  final String? currentSelection;

  const _CityPickerSheet({
    required this.title,
    required this.cities,
    this.currentSelection,
  });

  @override
  State<_CityPickerSheet> createState() => _CityPickerSheetState();
}

class _CityPickerSheetState extends State<_CityPickerSheet> {
  String _query = '';

  @override
  Widget build(BuildContext context) {
    final filtered = widget.cities.where((city) {
      if (_query.isEmpty) return true;
      final q = _query.toLowerCase();
      return city.name.toLowerCase().contains(q) ||
          (city.region?.toLowerCase().contains(q) ?? false);
    }).toList();

    return SizedBox(
      height: MediaQuery.of(context).size.height * 0.75,
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 10),
            child: Row(
              children: [
                Expanded(
                  child: Text(
                    widget.title,
                    style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                  ),
                ),
                IconButton(
                  onPressed: () => Navigator.pop(context),
                  icon: const Icon(Icons.close),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: TextField(
              autofocus: true,
              onChanged: (v) => setState(() => _query = v.trim()),
              decoration: const InputDecoration(
                hintText: 'Search city or region...',
                prefixIcon: Icon(Icons.search),
              ),
            ),
          ),
          const SizedBox(height: 8),
          Expanded(
            child: ListView.separated(
              itemCount: filtered.length,
              separatorBuilder: (_, _) => const Divider(height: 1),
              itemBuilder: (context, index) {
                final city = filtered[index];
                final isSelected = city.name == widget.currentSelection;
                return ListTile(
                  title: Text(city.name, style: const TextStyle(fontWeight: FontWeight.w600)),
                  subtitle: city.region != null && city.region!.isNotEmpty ? Text(city.region!) : null,
                  trailing: isSelected
                      ? const Icon(Icons.check_circle, color: EecColors.cyanPrimary)
                      : null,
                  onTap: () => Navigator.pop(context, city.name),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
