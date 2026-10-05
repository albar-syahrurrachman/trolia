import 'package:flutter/material.dart';

class NotificationHelper {
  static final GlobalKey<NavigatorState> navigatorKey = GlobalKey<NavigatorState>();
  static OverlayEntry? _currentEntry;

  static void showError(String message) {
    _showNotification(
      message,
      const Color(0xFFE53935),
      Icons.error_outline,
    );
  }

  static void showOtpError(String message) {
    _showNotification(
      message,
      const Color(0xFFFF4D4D),
      Icons.error_outline,
      borderRadius: 12,
      fontWeight: FontWeight.w600,
    );
  }

  static void showSuccess(String message) {
    _showNotification(
      message,
      const Color(0xFF43A047),
      Icons.check_circle_outline,
    );
  }

  static void showWarning(String message) {
    _showNotification(
      message,
      const Color(0xFFFF6600),
      Icons.warning_amber_outlined,
    );
  }

  static void _showNotification(
    String message,
    Color backgroundColor,
    IconData icon, {
    double borderRadius = 10,
    FontWeight fontWeight = FontWeight.bold,
  }) {
    final navigatorState = navigatorKey.currentState;
    final overlayState = navigatorState?.overlay;
    final context = navigatorKey.currentContext;
    print('NotificationHelper._showNotification called, navigatorState=$navigatorState, overlayState=$overlayState, context=$context');
    if (overlayState == null || context == null) {
      print('NotificationHelper: overlayState or context is null, cannot show notification');
      return;
    }

    _currentEntry?.remove();
    _currentEntry = null;

    final visible = ValueNotifier<bool>(false);
    final topPadding = MediaQuery.of(context).padding.top;

    final overlayEntry = OverlayEntry(
      builder: (context) {
        return Positioned(
          top: topPadding + 8,
          left: 16,
          right: 16,
          child: ValueListenableBuilder<bool>(
            valueListenable: visible,
            builder: (context, isVisible, child) {
              return AnimatedSlide(
                duration: const Duration(milliseconds: 300),
                curve: Curves.easeOut,
                offset: isVisible ? Offset.zero : const Offset(0, -1),
                child: AnimatedOpacity(
                  duration: const Duration(milliseconds: 300),
                  opacity: isVisible ? 1 : 0,
                  child: child,
                ),
              );
            },
            child: Material(
              color: Colors.transparent,
              child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                decoration: BoxDecoration(
                  color: backgroundColor,
                  borderRadius: BorderRadius.circular(borderRadius),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black26,
                      blurRadius: 8,
                      offset: const Offset(0, 3),
                    ),
                  ],
                ),
                child: Row(
                  children: [
                      Icon(icon, color: Colors.white, size: 18),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Text(
                        message,
                        style: TextStyle(
                          color: Colors.white,
                          fontWeight: fontWeight,
                          fontSize: 13,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        );
      },
    );

    _currentEntry = overlayEntry;
    overlayState.insert(overlayEntry);
    print('NotificationHelper: inserted overlay entry');

    WidgetsBinding.instance.addPostFrameCallback((_) {
      visible.value = true;
    });

    Future.delayed(const Duration(seconds: 3), () {
      visible.value = false;
      Future.delayed(const Duration(milliseconds: 300), () {
        if (_currentEntry == overlayEntry) {
          overlayEntry.remove();
          if (_currentEntry == overlayEntry) {
            _currentEntry = null;
          }
        }
      });
    });
  }
}
