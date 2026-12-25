import 'package:web_socket_channel/web_socket_channel.dart';

import '../application/ports.dart';

/// The line over a web socket.
class SocketWire implements Wire {
  SocketWire._(this._channel);

  final WebSocketChannel _channel;

  static Future<Wire> dial(Uri address) async {
    final channel = WebSocketChannel.connect(address);
    await channel.ready;
    return SocketWire._(channel);
  }

  @override
  Stream<String> get heard => _channel.stream.map((words) => '$words');

  @override
  void say(String text) => _channel.sink.add(text);

  @override
  Future<void> close() => _channel.sink.close();
}
