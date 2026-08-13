bool isVersionOutdated(String currentVersion, String requiredVersion) {
  final currentParts = currentVersion.split('.').map((part) {
    return int.tryParse(part.trim()) ?? 0;
  }).toList();
  final requiredParts = requiredVersion.split('.').map((part) {
    return int.tryParse(part.trim()) ?? 0;
  }).toList();

  final segmentCount = [currentParts.length, requiredParts.length].reduce((a, b) => a > b ? a : b);

  for (var i = 0; i < segmentCount; i++) {
    final currentPart = i < currentParts.length ? currentParts[i] : 0;
    final requiredPart = i < requiredParts.length ? requiredParts[i] : 0;

    if (currentPart < requiredPart) {
      return true;
    }
    if (currentPart > requiredPart) {
      return false;
    }
  }

  return false;
}
