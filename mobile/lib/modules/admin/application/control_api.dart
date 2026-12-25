import '../../../core/application/endpoint.dart';
import '../domain/control.dart';

/// Everything the team changes about the platform itself.
abstract final class ControlApi {
  static final groups = Endpoint.many('admin/settings', SettingGroup.new);
  static Endpoint<SettingForm> group(String key) => Endpoint.one('admin/settings/$key', SettingForm.new);
  static final words = Endpoint.one('admin/words', Wording.new);
  static final caches = Endpoint.many('admin/caches', CacheArea.new);
  static final clearCaches = Endpoint.none('admin/caches/clear');
  static final releases = Endpoint.many('admin/releases', AppRelease.new);
  static final addRelease = Endpoint.one('admin/releases', AppRelease.new);
  static Endpoint<AppRelease> release(String id) => Endpoint.one('admin/releases/$id', AppRelease.new);
  static Endpoint<void> restoreRelease(String id) => Endpoint.none('admin/releases/$id/restore');
  static Endpoint<void> purgeRelease(String id) => Endpoint.none('admin/releases/$id/purge');
}
