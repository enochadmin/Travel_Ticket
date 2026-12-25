import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/empty_state.dart';
import '../../models/dashboard_model.dart';
import '../../services/api_client.dart';
import '../../services/auth_session.dart';

class ProjectReportScreen extends StatefulWidget {
  final AuthSession session;

  const ProjectReportScreen({super.key, required this.session});

  @override
  State<ProjectReportScreen> createState() => ProjectReportScreenState();
}

class ProjectReportScreenState extends State<ProjectReportScreen> {
  String _period = 'all';
  bool _loading = true;
  String? _error;
  ProjectReportModel? _report;

  @override
  void initState() {
    super.initState();
    refresh();
  }

  Future<void> refresh() async {
    if (!mounted) return;
    setState(() {
      _loading = _report == null;
      _error = null;
    });
    try {
      final data = await widget.session.api.fetchProjectReport(period: _period);
      if (!mounted) return;
      setState(() {
        _report = data;
        _loading = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.message;
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = 'Failed to load project report: $e';
        _loading = false;
      });
    }
  }

  void _selectPeriod(String period) {
    if (_period == period) return;
    setState(() {
      _period = period;
      _loading = true;
    });
    refresh();
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final muted = isDark ? EecColors.darkMuted : EecColors.lightMuted;

    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_error != null && _report == null) {
      return ErrorStateView(message: _error!, onRetry: refresh);
    }

    final report = _report!;
    final projects = report.projects;
    final top = report.topProject;
    final peakCount = projects.fold<int>(
      1,
      (maxVal, item) => item.requestCount > maxVal ? item.requestCount : maxVal,
    );

    return RefreshIndicator(
      onRefresh: refresh,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 96),
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 880),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                // Header
                Text(
                  'Tickets by Project',
                  style: TextStyle(
                    fontSize: 21,
                    fontWeight: FontWeight.w700,
                    letterSpacing: -0.4,
                    color: isDark ? EecColors.darkText : EecColors.lightText,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'Mini report showing which project is requesting the most travel tickets.',
                  style: TextStyle(fontSize: 13, color: muted),
                ),
                const SizedBox(height: 14),

                // Period selector
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    _PeriodChip(
                      label: 'All Time',
                      selected: _period == 'all',
                      onTap: () => _selectPeriod('all'),
                    ),
                    _PeriodChip(
                      label: 'This Month',
                      selected: _period == 'month',
                      onTap: () => _selectPeriod('month'),
                    ),
                    _PeriodChip(
                      label: 'This Year',
                      selected: _period == 'year',
                      onTap: () => _selectPeriod('year'),
                    ),
                  ],
                ),
                const SizedBox(height: 16),

                if (_error != null) ...[
                  Container(
                    margin: const EdgeInsets.only(bottom: 12),
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    decoration: BoxDecoration(
                      color: EecColors.amber.withValues(alpha: 0.14),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: EecColors.amber.withValues(alpha: 0.4)),
                    ),
                    child: Row(
                      children: [
                        const Icon(Icons.warning_amber_rounded,
                            size: 18, color: EecColors.amber),
                        const SizedBox(width: 8),
                        Expanded(child: Text(_error!, style: const TextStyle(fontSize: 12.5))),
                        TextButton(onPressed: refresh, child: const Text('Retry')),
                      ],
                    ),
                  ),
                ],

                if (projects.isEmpty || top == null)
                  const Card(
                    child: Padding(
                      padding: EdgeInsets.all(28),
                      child: EmptyStateView(
                        icon: Icons.bar_chart_outlined,
                        title: 'No ticket data',
                        message: 'No travel requests found for the selected period.',
                      ),
                    ),
                  )
                else ...[
                  // #1 Top Requesting Project Spotlight
                  Container(
                    padding: const EdgeInsets.all(18),
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(16),
                      gradient: LinearGradient(
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                        colors: isDark
                            ? const [Color(0xFF0B3B47), Color(0xFF0F5769)]
                            : const [EecColors.deepTealDark, EecColors.deepTeal],
                      ),
                      boxShadow: [
                        BoxShadow(
                          color: EecColors.deepTeal.withValues(alpha: isDark ? 0.35 : 0.22),
                          blurRadius: 16,
                          offset: const Offset(0, 8),
                        ),
                      ],
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Wrap(
                          spacing: 8,
                          runSpacing: 4,
                          alignment: WrapAlignment.spaceBetween,
                          crossAxisAlignment: WrapCrossAlignment.center,
                          children: [
                            const Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(
                                  Icons.workspace_premium_rounded,
                                  size: 18,
                                  color: Color(0xFF7DD3FC),
                                ),
                                SizedBox(width: 6),
                                Flexible(
                                  child: Text(
                                    'TOP REQUESTING PROJECT',
                                    style: TextStyle(
                                      fontSize: 11,
                                      fontWeight: FontWeight.w700,
                                      letterSpacing: 0.9,
                                      color: Color(0xFFA5F3FC),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            Text(
                              '${top.sharePercent.toStringAsFixed(1)}% of total',
                              style: const TextStyle(
                                fontSize: 11.5,
                                fontWeight: FontWeight.w600,
                                color: Color(0xFFE0F7FA),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Text(
                          top.projectName,
                          style: const TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.w800,
                            color: Colors.white,
                            height: 1.2,
                          ),
                        ),
                        if (top.projectCode != null && top.projectCode!.isNotEmpty) ...[
                          const SizedBox(height: 2),
                          Text(
                            top.projectCode!,
                            style: const TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w500,
                              color: Color(0xFFBAE6FD),
                            ),
                          ),
                        ],
                        const SizedBox(height: 14),
                        Wrap(
                          spacing: 12,
                          runSpacing: 4,
                          alignment: WrapAlignment.spaceBetween,
                          crossAxisAlignment: WrapCrossAlignment.end,
                          children: [
                            Row(
                              mainAxisSize: MainAxisSize.min,
                              crossAxisAlignment: CrossAxisAlignment.end,
                              children: [
                                Text(
                                  '${top.requestCount}',
                                  style: const TextStyle(
                                    fontSize: 32,
                                    fontWeight: FontWeight.w800,
                                    color: Colors.white,
                                    height: 1.0,
                                  ),
                                ),
                                const SizedBox(width: 6),
                                Padding(
                                  padding: const EdgeInsets.only(bottom: 4),
                                  child: Text(
                                    top.requestCount == 1 ? 'ticket' : 'tickets',
                                    style: const TextStyle(
                                      fontSize: 13.5,
                                      fontWeight: FontWeight.w500,
                                      color: Color(0xFFBAE6FD),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            Padding(
                              padding: const EdgeInsets.only(bottom: 4),
                              child: Text(
                                'Out of ${report.totalRequests} total',
                                style: const TextStyle(
                                  fontSize: 12,
                                  color: Color(0xFFE0F7FA),
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        Wrap(
                          spacing: 14,
                          runSpacing: 6,
                          children: [
                            _MiniLegend(
                              color: const Color(0xFF34D399),
                              label: 'Approved: ${top.approvedCount}',
                            ),
                            _MiniLegend(
                              color: const Color(0xFFFBBF24),
                              label: 'Pending: ${top.pendingCount}',
                            ),
                            _MiniLegend(
                              color: const Color(0xFFFB7185),
                              label: 'Rejected: ${top.rejectedCount}',
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  // Summary Strip (compact 2-column row, no pills)
                  Row(
                    children: [
                      Expanded(
                        child: _ReportMetricBox(
                          label: 'TOTAL TICKETS',
                          value: '${report.totalRequests}',
                          accent: isDark ? EecColors.cyanBright : EecColors.deepTeal,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: _ReportMetricBox(
                          label: 'ACTIVE PROJECTS',
                          value: '${report.totalProjects}',
                          accent: isDark ? const Color(0xFF34D399) : EecColors.emerald,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),

                  // Full Project Ranking Card
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Text(
                            'Project Ranking',
                            style: TextStyle(
                              fontSize: 15.5,
                              fontWeight: FontWeight.w700,
                              color: isDark ? EecColors.darkText : EecColors.lightText,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            'Ordered by highest number of travel ticket requests',
                            style: TextStyle(fontSize: 12, color: muted),
                          ),
                          const SizedBox(height: 14),
                          ...List.generate(projects.length, (index) {
                            final item = projects[index];
                            final ratio = (item.requestCount / peakCount).clamp(0.03, 1.0);
                            final isTop = index == 0;
                            final barColor = isTop
                                ? (isDark ? EecColors.cyanBright : EecColors.deepTeal)
                                : EecColors.cyanPrimary;

                            return Padding(
                              padding: EdgeInsets.only(
                                bottom: index == projects.length - 1 ? 0 : 14,
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    crossAxisAlignment: CrossAxisAlignment.baseline,
                                    textBaseline: TextBaseline.alphabetic,
                                    children: [
                                      SizedBox(
                                        width: 26,
                                        child: Text(
                                          '#${index + 1}',
                                          style: TextStyle(
                                            fontSize: 12,
                                            fontWeight: FontWeight.w800,
                                            color: isTop ? barColor : muted,
                                          ),
                                        ),
                                      ),
                                      Expanded(
                                        child: Text(
                                          item.projectName,
                                          maxLines: 2,
                                          overflow: TextOverflow.ellipsis,
                                          style: TextStyle(
                                            fontSize: 13.5,
                                            fontWeight:
                                                isTop ? FontWeight.w700 : FontWeight.w600,
                                            color: isDark
                                                ? EecColors.darkText
                                                : EecColors.lightText,
                                          ),
                                        ),
                                      ),
                                      const SizedBox(width: 8),
                                      Text(
                                        '${item.requestCount}',
                                        style: TextStyle(
                                          fontSize: 14,
                                          fontWeight: FontWeight.w800,
                                          color: isTop
                                              ? barColor
                                              : (isDark
                                                  ? EecColors.darkText
                                                  : EecColors.lightText),
                                        ),
                                      ),
                                      const SizedBox(width: 5),
                                      Text(
                                        '(${item.sharePercent.toStringAsFixed(0)}%)',
                                        style: TextStyle(fontSize: 11.5, color: muted),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 6),
                                  Padding(
                                    padding: const EdgeInsets.only(left: 26),
                                    child: ClipRRect(
                                      borderRadius: BorderRadius.circular(999),
                                      child: LinearProgressIndicator(
                                        value: ratio,
                                        minHeight: isTop ? 9 : 7,
                                        backgroundColor: isDark
                                            ? EecColors.darkBorder
                                            : const Color(0xFFE2E8F0),
                                        valueColor:
                                            AlwaysStoppedAnimation<Color>(barColor),
                                      ),
                                    ),
                                  ),
                                  const SizedBox(height: 4),
                                  Padding(
                                    padding: const EdgeInsets.only(left: 26),
                                    child: Text(
                                      'Approved ${item.approvedCount} · Pending ${item.pendingCount} · Rejected ${item.rejectedCount}',
                                      style: TextStyle(fontSize: 11, color: muted),
                                    ),
                                  ),
                                ],
                              ),
                            );
                          }),
                        ],
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _PeriodChip extends StatelessWidget {
  final String label;
  final bool selected;
  final VoidCallback onTap;

  const _PeriodChip({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return ChoiceChip(
      label: Text(
        label,
        style: TextStyle(
          fontSize: 12.5,
          fontWeight: FontWeight.w600,
          color: selected
              ? Colors.white
              : (isDark ? EecColors.darkText : EecColors.lightText),
        ),
      ),
      selected: selected,
      onSelected: (_) => onTap(),
      selectedColor: isDark ? EecColors.cyanPrimary : EecColors.deepTeal,
      backgroundColor: isDark ? EecColors.darkSurface : Colors.white,
      side: BorderSide(
        color: selected
            ? Colors.transparent
            : (isDark ? EecColors.darkBorder : EecColors.lightBorder),
      ),
      showCheckmark: false,
    );
  }
}

class _ReportMetricBox extends StatelessWidget {
  final String label;
  final String value;
  final Color accent;

  const _ReportMetricBox({
    required this.label,
    required this.value,
    required this.accent,
  });

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              label,
              style: TextStyle(
                fontSize: 10.5,
                fontWeight: FontWeight.w700,
                letterSpacing: 0.4,
                color: accent,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              value,
              style: const TextStyle(
                fontSize: 22,
                fontWeight: FontWeight.w800,
                height: 1.1,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _MiniLegend extends StatelessWidget {
  final Color color;
  final String label;

  const _MiniLegend({required this.color, required this.label});

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 7,
          height: 7,
          decoration: BoxDecoration(color: color, shape: BoxShape.circle),
        ),
        const SizedBox(width: 5),
        Text(
          label,
          style: const TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w600,
            color: Color(0xFFF1F5F9),
          ),
        ),
      ],
    );
  }
}
