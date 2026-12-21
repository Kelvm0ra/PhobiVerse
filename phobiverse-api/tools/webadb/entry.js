// PhobiVerse headset USB setup in the browser (WebUSB + ADB), built on the open-source @yume-chan/adb libraries (MIT).
// Exposes window.PVWebAdb. Nothing leaves the browser except what the site's own code sends to its server.
import { Adb, AdbDaemonTransport } from "@yume-chan/adb";
import AdbWebCredentialStore from "@yume-chan/adb-credential-web";
import { AdbDaemonWebUsbDeviceManager } from "@yume-chan/adb-daemon-webusb";
import { PackageManager } from "@yume-chan/android-bin";

const PKG = "com.boomvr.room";
const ACTIVITY = "com.unity3d.player.UnityPlayerGameActivity";
const PORT = 6767;
const SAFE_JSON = /^[\x20-\x7e]{2,1024}$/;   // plain printable ASCII only, so quoting it for the device shell is safe

let adb = null, usbDevice = null;

function manager() { return AdbDaemonWebUsbDeviceManager.BROWSER; }

function supported() {
  return !!manager() && window.isSecureContext === true;
}

const sq = text => "'" + String(text).replace(/'/g, "'\\''") + "'";
async function sh(command) { return (await adb.subprocess.noneProtocol.spawnWaitText(command)).trim(); }

/** Ask for the USB device (browser picker), authenticate (the headset shows "Allow USB debugging"). Returns { serial, model }. */
async function connect(onStep) {
  if (!supported()) throw Object.assign(new Error("webusb_unsupported"), { code: "webusb_unsupported" });
  await disconnect();
  const device = await manager().requestDevice();
  if (!device) throw Object.assign(new Error("no_device_chosen"), { code: "no_device_chosen" });
  let connection;
  try { connection = await device.connect(); }
  catch (e) {
    const busy = /busy|claim|access/i.test(String(e && e.message));
    throw Object.assign(new Error(busy ? "usb_busy" : "usb_connect_failed"), { code: busy ? "usb_busy" : "usb_connect_failed", cause: e });
  }
  if (onStep) onStep("authorizing");
  const transport = await AdbDaemonTransport.authenticate({
    serial: device.serial,
    connection,
    credentialStore: new AdbWebCredentialStore("PhobiVerse")
  });
  adb = new Adb(transport);
  usbDevice = device;
  let model = "";
  try { model = await sh("getprop ro.product.model"); } catch (e) { /* optional */ }
  return { serial: device.serial, model };
}

async function disconnect() {
  try { if (adb) await adb.close(); } catch (e) { /* already closed */ }
  adb = null; usbDevice = null;
}

function need() { if (!adb) throw Object.assign(new Error("not_connected"), { code: "not_connected" }); }

async function appInstalled() {
  need();
  return (await sh("pm path " + PKG)).startsWith("package:");
}

/** Install an APK: a File/Blob, or { stream, size } (e.g. a fetch body), with progress callback (0..1). Replaces an existing install signed with the same key. */
async function installApk(source, onProgress) {
  need();
  const size = source.size;
  const input = typeof source.stream === "function" ? source.stream() : source.stream;
  let sent = 0;
  const counter = new TransformStream({
    transform(chunk, controller) {
      sent += chunk.byteLength;
      if (onProgress) onProgress(Math.min(1, sent / size));
      controller.enqueue(chunk);
    }
  });
  const pm = new PackageManager(adb);
  try {
    await pm.installStream(size, input.pipeThrough(counter), { grantRuntimePermissions: true });
  } catch (e) {
    const text = String(e && e.message || e);
    const code = /INSTALL_FAILED_UPDATE_INCOMPATIBLE|signatures do not match/i.test(text) ? "signature_mismatch"
      : /INSUFFICIENT_STORAGE/i.test(text) ? "no_space" : "install_failed";
    throw Object.assign(new Error(code), { code, detail: text.slice(0, 300) });
  }
}

/** Restart the app cold with the account's device id + key (and optional server address) in the launch intent. */
async function provisionAndLaunch(link) {
  need();
  const json = JSON.stringify({ deviceId: link.deviceId, key: link.key, server: link.server || "" });
  if (!SAFE_JSON.test(json)) throw Object.assign(new Error("bad_link"), { code: "bad_link" });
  await sh("input keyevent KEYCODE_WAKEUP");
  await sh("am force-stop " + PKG);
  const out = await sh("am start -n " + PKG + "/" + ACTIVITY + " --es boom_link " + sq(json));
  if (/error|exception/i.test(out)) throw Object.assign(new Error("launch_failed"), { code: "launch_failed", detail: out.slice(0, 300) });
}

/** Switch the headset to wireless adb on port 5555 (lost when the headset restarts) and return its Wi-Fi IPv4 address ("" if unknown). */
async function enableWireless() {
  need();
  await adb.tcpip.setPort(5555);
  let ip = "";
  try {
    const out = await sh("ip -f inet addr show wlan0");
    const m = /inet (\d+\.\d+\.\d+\.\d+)/.exec(out);
    if (m) ip = m[1];
  } catch (e) { /* optional */ }
  return ip;
}

/** GET /info of the app through adb (tcp:6767). Returns the parsed JSON or null. */
async function readInfo() {
  need();
  let socket;
  try { socket = await adb.createSocket("tcp:" + PORT); } catch (e) { return null; }
  try {
    const writer = socket.writable.getWriter();
    await writer.write(new TextEncoder().encode("GET /info HTTP/1.1\r\nHost: 127.0.0.1\r\nConnection: close\r\n\r\n"));
    writer.releaseLock();
    const reader = socket.readable.getReader();
    const dec = new TextDecoder();
    let text = "";
    const deadline = Date.now() + 4000;
    while (Date.now() < deadline && text.length < 16384) {
      const r = await Promise.race([reader.read(), new Promise(res => setTimeout(() => res({ timeout: true }), 1500))]);
      if (r.timeout || r.done) break;
      text += dec.decode(r.value, { stream: true });
    }
    const body = text.slice(text.indexOf("\r\n\r\n") + 4);
    const j = JSON.parse(body);
    return j && j.app === "PhobiaVerse" ? j : null;
  } catch (e) { return null; }
  finally { try { await socket.close(); } catch (e) { /* ignore */ } }
}

/** Wait until the app answers /info; resolves with the info or null after the timeout. */
async function waitInfo(seconds, onTick) {
  for (let i = 0; i < seconds; i++) {
    const info = await readInfo();
    if (info) return info;
    if (onTick) onTick(i);
    await new Promise(r => setTimeout(r, 1000));
  }
  return null;
}

window.PVWebAdb = { PKG, supported, connect, disconnect, appInstalled, installApk, provisionAndLaunch, enableWireless, readInfo, waitInfo, isConnected: () => !!adb };
