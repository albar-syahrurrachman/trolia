import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:trolia_mobile/widgets/alasan_pembatalan_sheet.dart';

void main() {
  testWidgets('bottom sheet uses scroll view for keyboard-safe content', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) => Scaffold(
            body: Center(
              child: ElevatedButton(
                onPressed: () => showAlasanPembatalanSheet(context),
                child: const Text('Buka sheet'),
              ),
            ),
          ),
        ),
      ),
    );

    await tester.tap(find.text('Buka sheet'));
    await tester.pumpAndSettle();

    expect(find.byType(SingleChildScrollView), findsOneWidget);
  });
}
