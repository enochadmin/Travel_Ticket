import 'package:flutter/foundation.dart' show kDebugMode;
import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_update_banner.dart';
import '../../core/widgets/eec_brand_logo.dart';
import '../../core/widgets/server_url_dialog.dart';
import '../../services/api_client.dart';
import '../../services/auth_session.dart';

class LoginScreen extends StatefulWidget {
  final AuthSession session;

  const LoginScreen({super.key, required this.session});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();

  bool _obscurePassword = true;
  bool _submitting = false;
  String? _errorMessage;

  @override
  void dispose() {
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    FocusScope.of(context).unfocus();

    setState(() {
      _submitting = true;
      _errorMessage = null;
    });

    try {
      await widget.session.signIn(
        _emailController.text.trim(),
        _passwordController.text,
      );
    } on ApiException catch (e) {
      if (mounted) {
        setState(() => _errorMessage = e.message);
      }
    } catch (e) {
      if (mounted) {
        setState(() => _errorMessage = 'Sign-in failed: $e');
      }
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  Future<void> _openServerSettings() => showServerUrlDialog(context, widget.session);

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      body: Stack(
        children: [
          Positioned.fill(
            child: Container(
              decoration: BoxDecoration(
                color: isDark ? EecColors.darkBg : EecColors.lightBg,
              ),
            ),
          ),
          Positioned.fill(
            child: CustomPaint(
              painter: BlueprintGridPainter(
                lineColor: (isDark ? EecColors.darkBorder : EecColors.lightBorder)
                    .withValues(alpha: isDark ? 0.35 : 0.75),
              ),
            ),
          ),
          SafeArea(
            child: Column(
              children: [
                if (widget.session.shouldPromptUpdate)
                  AppUpdateBanner(
                    session: widget.session,
                    info: widget.session.availableUpdate!,
                  ),
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                  child: Row(
                    mainAxisAlignment: kDebugMode
                        ? MainAxisAlignment.spaceBetween
                        : MainAxisAlignment.end,
                    children: [
                      if (kDebugMode)
                        TextButton.icon(
                          onPressed: _openServerSettings,
                          icon: const Icon(Icons.dns_outlined, size: 18),
                          label: const Text('Server URL'),
                        ),
                      IconButton(
                        tooltip: isDark ? 'Switch to light mode' : 'Switch to dark mode',
                        onPressed: widget.session.toggleThemeMode,
                        icon: Icon(isDark ? Icons.light_mode_outlined : Icons.dark_mode_outlined),
                      ),
                    ],
                  ),
                ),
                Expanded(
                  child: Center(
                    child: SingleChildScrollView(
                      padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
                      child: ConstrainedBox(
                        constraints: const BoxConstraints(maxWidth: 420),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const EecBrandHeader(),
                            const SizedBox(height: 24),
                            Card(
                              elevation: isDark ? 0 : 2,
                              shadowColor: EecColors.deepTealDark.withValues(alpha: 0.10),
                              child: Padding(
                                padding: const EdgeInsets.all(22),
                                child: Form(
                                  key: _formKey,
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.stretch,
                                    children: [
                                      Text(
                                        'Sign in to TravelPass',
                                        style: Theme.of(context).textTheme.titleLarge?.copyWith(
                                              fontWeight: FontWeight.w600,
                                            ),
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        'Requesters, PMs, Commercial Directors & Reception',
                                        style: TextStyle(
                                          fontSize: 12.5,
                                          color: isDark ? EecColors.darkMuted : EecColors.lightMuted,
                                        ),
                                      ),
                                      const SizedBox(height: 18),
                                      if (widget.session.sessionNotice != null) ...[
                                        Container(
                                          padding: const EdgeInsets.all(12),
                                          decoration: BoxDecoration(
                                            color: EecColors.amber.withValues(alpha: 0.10),
                                            borderRadius: BorderRadius.circular(10),
                                            border: Border.all(
                                              color: EecColors.amber.withValues(alpha: 0.35),
                                            ),
                                          ),
                                          child: Row(
                                            crossAxisAlignment: CrossAxisAlignment.start,
                                            children: [
                                              const Icon(Icons.schedule,
                                                  size: 18, color: EecColors.amber),
                                              const SizedBox(width: 8),
                                              Expanded(
                                                child: Text(
                                                  widget.session.sessionNotice!,
                                                  style: TextStyle(
                                                    fontSize: 12.5,
                                                    color: isDark
                                                        ? const Color(0xFFFCD34D)
                                                        : const Color(0xFF92400E),
                                                    fontWeight: FontWeight.w500,
                                                  ),
                                                ),
                                              ),
                                              InkWell(
                                                onTap: widget.session.clearSessionNotice,
                                                child: const Icon(Icons.close, size: 16),
                                              ),
                                            ],
                                          ),
                                        ),
                                        const SizedBox(height: 14),
                                      ],
                                      if (_errorMessage != null) ...[
                                        Container(
                                          padding: const EdgeInsets.all(12),
                                          decoration: BoxDecoration(
                                            color: EecColors.rose.withValues(alpha: 0.10),
                                            borderRadius: BorderRadius.circular(12),
                                            border: Border.all(
                                              color: EecColors.rose.withValues(alpha: 0.35),
                                            ),
                                          ),
                                          child: Row(
                                            crossAxisAlignment: CrossAxisAlignment.start,
                                            children: [
                                              const Icon(Icons.error_outline,
                                                  size: 18, color: EecColors.rose),
                                              const SizedBox(width: 8),
                                              Expanded(
                                                child: Text(
                                                  _errorMessage!,
                                                  style: const TextStyle(
                                                    fontSize: 13,
                                                    color: EecColors.rose,
                                                    fontWeight: FontWeight.w600,
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                        const SizedBox(height: 14),
                                      ],
                                      TextFormField(
                                        controller: _emailController,
                                        keyboardType: TextInputType.emailAddress,
                                        textInputAction: TextInputAction.next,
                                        autofillHints: const [AutofillHints.email],
                                        decoration: const InputDecoration(
                                          labelText: 'Work Email',
                                          hintText: 'name@eeigconstruction.com',
                                          prefixIcon: Icon(Icons.email_outlined),
                                        ),
                                        validator: (value) {
                                          final text = value?.trim() ?? '';
                                          if (text.isEmpty) return 'Email is required.';
                                          if (!text.contains('@')) return 'Enter a valid email address.';
                                          return null;
                                        },
                                      ),
                                      const SizedBox(height: 14),
                                      TextFormField(
                                        controller: _passwordController,
                                        obscureText: _obscurePassword,
                                        textInputAction: TextInputAction.done,
                                        onFieldSubmitted: (_) => _submitting ? null : _submit(),
                                        decoration: InputDecoration(
                                          labelText: 'Password',
                                          prefixIcon: const Icon(Icons.lock_outline),
                                          suffixIcon: IconButton(
                                            tooltip: _obscurePassword ? 'Show password' : 'Hide password',
                                            onPressed: () {
                                              setState(() => _obscurePassword = !_obscurePassword);
                                            },
                                            icon: Icon(
                                              _obscurePassword
                                                  ? Icons.visibility_outlined
                                                  : Icons.visibility_off_outlined,
                                            ),
                                          ),
                                        ),
                                        validator: (value) {
                                          if (value == null || value.isEmpty) {
                                            return 'Password is required.';
                                          }
                                          return null;
                                        },
                                      ),
                                      const SizedBox(height: 20),
                                      ElevatedButton(
                                        onPressed: _submitting ? null : _submit,
                                        child: _submitting
                                            ? const SizedBox(
                                                width: 20,
                                                height: 20,
                                                child: CircularProgressIndicator(
                                                  strokeWidth: 2.2,
                                                  color: Colors.white,
                                                ),
                                              )
                                            : const Text('Sign In'),
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
