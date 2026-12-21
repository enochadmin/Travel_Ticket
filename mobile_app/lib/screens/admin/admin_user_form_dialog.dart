import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../models/admin_models.dart';
import '../../models/project_model.dart';
import '../../services/api_client.dart';
import '../../services/auth_session.dart';

Future<AdminUserItem?> showAdminUserFormDialog(
  BuildContext context, {
  required AuthSession session,
  required List<String> roles,
  required List<ProjectModel> projects,
  AdminUserItem? existingUser,
}) {
  return showDialog<AdminUserItem>(
    context: context,
    builder: (_) => _AdminUserFormDialog(
      session: session,
      roles: roles,
      projects: projects,
      existingUser: existingUser,
    ),
  );
}

class _AdminUserFormDialog extends StatefulWidget {
  final AuthSession session;
  final List<String> roles;
  final List<ProjectModel> projects;
  final AdminUserItem? existingUser;

  const _AdminUserFormDialog({
    required this.session,
    required this.roles,
    required this.projects,
    this.existingUser,
  });

  @override
  State<_AdminUserFormDialog> createState() => _AdminUserFormDialogState();
}

class _AdminUserFormDialogState extends State<_AdminUserFormDialog> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _nameController;
  late final TextEditingController _emailController;
  late final TextEditingController _passwordController;
  late final TextEditingController _jobTitleController;
  late final TextEditingController _phoneController;

  late String _selectedRole;
  int? _selectedProjectId;
  late String _selectedStatus;
  bool _obscurePassword = true;
  bool _saving = false;
  String? _formError;
  Map<String, List<String>> _fieldErrors = const {};

  bool get _isEditing => widget.existingUser != null;

  @override
  void initState() {
    super.initState();
    final existing = widget.existingUser;
    _nameController = TextEditingController(text: existing?.name ?? '');
    _emailController = TextEditingController(text: existing?.email ?? '');
    _passwordController = TextEditingController();
    _jobTitleController = TextEditingController(text: existing?.jobTitle ?? '');
    _phoneController = TextEditingController(text: existing?.phone ?? '');

    final availableRoles = widget.roles.isNotEmpty ? widget.roles : ['user'];
    _selectedRole = existing != null && availableRoles.contains(existing.primaryRole)
        ? existing.primaryRole
        : (availableRoles.contains('user') ? 'user' : availableRoles.first);

    _selectedProjectId = existing?.projectId;
    _selectedStatus = existing?.status ?? 'active';
  }

  @override
  void dispose() {
    _nameController.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    _jobTitleController.dispose();
    _phoneController.dispose();
    super.dispose();
  }

  String? _fieldError(String key) {
    final errors = _fieldErrors[key];
    return (errors != null && errors.isNotEmpty) ? errors.first : null;
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() {
      _saving = true;
      _formError = null;
      _fieldErrors = const {};
    });

    final password = _passwordController.text;
    final payload = <String, dynamic>{
      'name': _nameController.text.trim(),
      'email': _emailController.text.trim(),
      'role': _selectedRole,
      'project_id': _selectedProjectId,
      'status': _selectedStatus,
      'job_title': _jobTitleController.text.trim().isEmpty
          ? null
          : _jobTitleController.text.trim(),
      'phone': _phoneController.text.trim().isEmpty
          ? null
          : _phoneController.text.trim(),
    };
    if (password.isNotEmpty) {
      payload['password'] = password;
    }

    try {
      final saved = _isEditing
          ? await widget.session.api.updateAdminUser(widget.existingUser!.id, payload)
          : await widget.session.api.createAdminUser(payload);

      if (!mounted) return;
      Navigator.pop(context, saved);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _formError = e.message;
        _fieldErrors = e.fieldErrors;
        _saving = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _formError = 'Failed to save user: $e';
        _saving = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final availableRoles = widget.roles.isNotEmpty
        ? widget.roles
        : ['admin', 'user', 'project-manager', 'commercial-director', 'reception'];
    final existing = widget.existingUser;
    final validProjectValue =
        widget.projects.any((p) => p.id == _selectedProjectId) ? _selectedProjectId : null;

    return AlertDialog(
      title: Text(_isEditing ? 'Edit User: ${existing!.name}' : 'Create New User'),
      content: SizedBox(
        width: 480,
        child: SingleChildScrollView(
          padding: const EdgeInsets.only(top: 6),
          child: Form(
            key: _formKey,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (_formError != null) ...[
                  Container(
                    padding: const EdgeInsets.all(10),
                    margin: const EdgeInsets.only(bottom: 12),
                    decoration: BoxDecoration(
                      color: EecColors.rose.withValues(alpha: 0.10),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: EecColors.rose.withValues(alpha: 0.4)),
                    ),
                    child: Text(
                      _formError!,
                      style: const TextStyle(fontSize: 12.5, color: EecColors.rose),
                    ),
                  ),
                ],
                if (existing?.requestedProjectName != null &&
                    existing!.requestedProjectName!.isNotEmpty) ...[
                  Container(
                    padding: const EdgeInsets.all(10),
                    margin: const EdgeInsets.only(bottom: 12),
                    decoration: BoxDecoration(
                      color: EecColors.cyanPrimary.withValues(alpha: 0.10),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Text(
                      'Requested during sign-up: ${existing.requestedProjectName}',
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
                    ),
                  ),
                ],
                TextFormField(
                  controller: _nameController,
                  decoration: InputDecoration(
                    labelText: 'Full Name *',
                    errorText: _fieldError('name'),
                  ),
                  textInputAction: TextInputAction.next,
                  validator: (v) =>
                      (v == null || v.trim().isEmpty) ? 'Full name is required' : null,
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _emailController,
                  keyboardType: TextInputType.emailAddress,
                  decoration: InputDecoration(
                    labelText: 'Email Address *',
                    errorText: _fieldError('email'),
                  ),
                  textInputAction: TextInputAction.next,
                  validator: (v) {
                    if (v == null || v.trim().isEmpty) return 'Email is required';
                    if (!v.contains('@')) return 'Enter a valid email address';
                    return null;
                  },
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<String>(
                  initialValue: _selectedRole,
                  isExpanded: true,
                  decoration: InputDecoration(
                    labelText: 'Role *',
                    errorText: _fieldError('role'),
                  ),
                  items: availableRoles
                      .map((role) => DropdownMenuItem(
                            value: role,
                            child: Text(formatRoleDisplay(role)),
                          ))
                      .toList(),
                  onChanged: (v) {
                    if (v != null) setState(() => _selectedRole = v);
                  },
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<int?>(
                  initialValue: validProjectValue,
                  isExpanded: true,
                  decoration: InputDecoration(
                    labelText: 'Assigned Project',
                    errorText: _fieldError('project_id'),
                  ),
                  items: [
                    const DropdownMenuItem<int?>(
                      value: null,
                      child: Text('None (Unassigned)'),
                    ),
                    ...widget.projects.map(
                      (p) => DropdownMenuItem<int?>(
                        value: p.id,
                        child: Text(
                          p.manager != null
                              ? '${p.displayLabel} · PM: ${p.manager!.name}'
                              : p.displayLabel,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    ),
                  ],
                  onChanged: (v) => setState(() => _selectedProjectId = v),
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<String>(
                  initialValue: _selectedStatus,
                  isExpanded: true,
                  decoration: InputDecoration(
                    labelText: 'Account Status',
                    errorText: _fieldError('status'),
                  ),
                  items: const [
                    DropdownMenuItem(value: 'active', child: Text('Active')),
                    DropdownMenuItem(value: 'inactive', child: Text('Inactive (Blocked)')),
                  ],
                  onChanged: (v) {
                    if (v != null) setState(() => _selectedStatus = v);
                  },
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _jobTitleController,
                  decoration: InputDecoration(
                    labelText: 'Job Title (Optional)',
                    errorText: _fieldError('job_title'),
                  ),
                  textInputAction: TextInputAction.next,
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _phoneController,
                  keyboardType: TextInputType.phone,
                  decoration: InputDecoration(
                    labelText: 'Phone Number (Optional)',
                    errorText: _fieldError('phone'),
                  ),
                  textInputAction: TextInputAction.next,
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _passwordController,
                  obscureText: _obscurePassword,
                  decoration: InputDecoration(
                    labelText: _isEditing ? 'New Password (Optional)' : 'Password (Optional)',
                    helperText: _isEditing
                        ? 'Leave blank to keep the existing password.'
                        : 'Leave blank to use "password" and require change on first login.',
                    helperMaxLines: 2,
                    errorText: _fieldError('password'),
                    suffixIcon: IconButton(
                      onPressed: () => setState(() => _obscurePassword = !_obscurePassword),
                      icon: Icon(_obscurePassword ? Icons.visibility : Icons.visibility_off),
                    ),
                  ),
                  validator: (v) {
                    if (v != null && v.isNotEmpty && v.length < 8) {
                      return 'Password must be at least 8 characters';
                    }
                    return null;
                  },
                ),
              ],
            ),
          ),
        ),
      ),
      actions: [
        TextButton(
          onPressed: _saving ? null : () => Navigator.pop(context),
          child: const Text('Cancel'),
        ),
        ElevatedButton(
          onPressed: _saving ? null : _submit,
          child: _saving
              ? const SizedBox(
                  width: 18,
                  height: 18,
                  child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                )
              : Text(_isEditing ? 'Save Changes' : 'Create User'),
        ),
      ],
    );
  }
}
