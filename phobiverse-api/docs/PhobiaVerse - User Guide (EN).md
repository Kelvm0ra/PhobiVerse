# PhobiaVerse — User Guide (English)

For therapists and patients. Related: [[PhobiaVerse]], [[PhobiaVerse - Running the app and therapist web]], [[PhobiaVerse - User Guide (ID)]]. Updated 2026-12-15. Indonesian version: see the linked note.

> PhobiaVerse is a therapy tool. It supports a trained therapist; it does not replace one. The patient can stop at any time.

---

# Part 1 — For the therapist

## Where to get the app
- **Download link (private):** https://github.com/Nyxlist/PhobiaVerseAPK/releases/latest . It is a private GitHub repository: ask the owner to add your GitHub account first, then sign in to download `Boom-Setup.zip`.
- **Windows installer:** `Boom-Setup.zip` in the shared folder `\\B201-Telematics\Shared\Boom` (about 400 MB). Extract it, double-click **Install.cmd**, and follow the window. It needs no administrator rights and nothing else installed.
- The window checks the headset first: plug in the Quest, put it on and choose **Allow USB debugging**. It shows "Quest 3 is connected and readable" (and enough free space) before **Install on PC and headset** turns on. Without a headset you can still choose **Install on PC only** and do the headset later.
- It installs Boom Helper and adb on the PC (starts with Windows, entries in the Start menu and in Windows "Installed apps") and the app on the headset. Remove it from the PC with **Uninstall Boom** in the Start menu.
- **Updating:** run the newer `Boom-Setup.zip` the same way. Patients and headset pairing stay as they are.
- **From the website:** if the clinic's site has a download address set (`apk_url`), the USB setup in section 0 can also install the app without a file.

## 0. First-time setup of a headset (once per headset)
1. Use **Chrome or Edge** on the PC, signed in to the therapist website. If login asks for "I am not a robot", tick it. You can also sign in with your Google/Gmail account.
2. Plug the Quest 3 into the PC with a USB cable and put the headset on.
3. Open **Live VR → Headset saya → Setup headset lewat USB**. Choose the `Boom.apk` file (leave it empty if your clinic's site downloads it for you, or if the app is already on the headset). Tick the wireless option only if you were told to.
4. Press **Mulai**, choose the Quest in the browser window, then in the headset choose **Allow USB debugging** (tick "Always allow").
5. Wait for "Selesai" (installing takes a few minutes; do not unplug). The headset now appears in **Headset saya**, linked to your account. You can unplug the cable.
- If it says USB is busy: close other programs that use the headset (adb, the Boom Helper) and try again. The first time on Linux the PC may need a USB rule for the Quest.
- A headset set up once does not need the cable again for pairing; the key is kept in your account and works from any PC you sign in on.

### Controlling the headset without a cable (relay or clinic bridge)
- **Relay (from anywhere):** the headset and your browser both connect *out* to a relay server, so the headset can be on a different network. Your IT person runs the relay and sets its address once (`link_server`); the USB setup writes it to the headset. No router changes are needed.
- **Clinic bridge (nothing leaves the building):** run the relay on the therapist PC in bridge mode. The headset connects over the clinic Wi-Fi to that PC (a private address such as `192.168.x.x`). Only that PC can control it, and the PC's firewall must allow port 8100.
- If the headset does not appear after setup: check it is switched on and worn once (the app starts a connection only while running), then press **Hubungkan ke VR**.
- When you set **Bridge design** to Steel grate or Glass deck at a height of 30 m or 60 m, the site asks you to confirm first; press Cancel to keep the previous choice.
- On the headset, the snake controls panel (Stop, Back) has a **Return to desk** button too (also key R), which sends a snake on the patient's hand down to the desk.

## 1. Before the session (5 minutes)
1. Charge the Quest 3 and make sure the headset has the PhobiaVerse (Boom) app installed.
2. Clear a seat for the patient, with about 2 × 2 m free around them. Level 3 (mixed reality) also needs a normal, lit room and a desk.
3. Open the therapist website in a browser on your PC or laptop and log in (**Masuk**). First time only: **Daftar** to create an account.
4. Start the app on the headset (put it on first). The website finds it by itself over the USB cable, or over Wi-Fi/VPN if your helper set that up.

## 2. Add a patient
1. Click **+** (Tambah pasien).
2. Fill in the name and the main symptoms (Q&A gejala): what the fear is, when it started, what triggers it, how it affects daily life.
3. Tick the phobia(s) the patient has. Only these phobias are used for this patient.
4. Click **Simpan pasien**.

To change phobias later, edit the ticks and click **Simpan fobia**. **Hapus pasien permanen** deletes the patient and all their records: only use it when you are sure.

## 3. The levels and progress
Every phobia has three levels, from easy to hard:

| Level | What it is |
|---|---|
| 1 | A virtual place, viewed from a safe distance |
| 2 | A closer, more active virtual place |
| 3 | Mixed reality: it happens in the patient's own room |

- A new patient starts with **level 1 open** and **levels 2 and 3 locked**.
- Open the next level yourself with **Buka level berikutnya** (tab **Progres level**) once the patient is ready. The headset will not let the patient enter a locked level.
- You can still start a locked level on purpose: the site asks you to confirm a forced start.

## 4. Run a session
1. Select the patient. The site tells the headset who is playing.
2. Open the tab **Live VR**. Check the headset status shows connected (if not, see Troubleshooting).
3. Tick the safety briefing box. Tell the patient what will happen and that they can stop at any time.
4. Pick the phobia and level, adjust the settings (see section 5), then click **Mulai level**.
5. Watch the patient (and the live mirror: **Layar penuh** or **Jendela cermin**).
6. **Hentikan level** stops the level straight away. It stays visible on the page while you scroll. It does not ask for confirmation, because speed matters.
7. When done, record the session (tab **Catat sesi**): SUDS before / peak / after (0–100), notes, and therapy stage (**Simpan sesi**).

### In an emergency
- A red banner appears if the patient triggers the emergency exit (holding the wrist). The headset fades to a calm resting room with a breathing exercise.
- **Tutup** only hides the banner on the website. To bring the patient out of the calm room, use the headset console (open it with **Hubungkan ke VR** / the embedded panel).
- Talk to the patient calmly. Stopping and resting is always allowed.

## 5. Settings
Every level has settings, such as water depth, snake distance, how many insects, bridge height. They start gentle.
- Change a setting while the patient is inside: it applies right away.
- Prepare settings before the session and click **Simpan preset** to keep them for this patient and level.
- Rule of thumb: raise **one** thing at a time, ask for a SUDS rating, then continue.
- Intense options (for example cracking glass or a stalled lift) are off or low by default on purpose.

## 6. Tabs on the page
| Tab | Use |
|---|---|
| Live VR | Connect to the headset, start/stop levels, live settings, mirror |
| Catat sesi | Record a therapy session and SUDS scores |
| Tren SUDS | Chart of SUDS over time |
| Statistik VR | Peak arousal and statistics of VR sessions |
| Riwayat terapi | History of therapy sessions |
| Progres level | Which levels are open; open the next one |
| Riwayat VR | Each VR session: events, peak arousal, recovery time |

VR session data is only shown when the patient agreed to share it. Level progress is always visible to you.

## 7. Troubleshooting
| Problem | What to do |
|---|---|
| "Headset not found" | Put the headset on, start the app, plug in the USB cable (accept "Allow USB debugging"), wait a few seconds. |
| Start does nothing | Tick the safety briefing box. Check the level is open (**Progres level**). |
| "Level locked" | Open it with **Buka level berikutnya**, or confirm the forced start. |
| Note about a different catalog or app version | The site and the app are slightly out of sync: some options may be missing. Update the app or the site. |
| Link drops | The site waits for three failed checks before it disconnects. Check Wi-Fi/cable, then press **Hubungkan ke VR**. |
| Mirror is grey in level 3 | Normal: the real room cannot be captured. Tick "Show detected room". |
| No alarm sound | Click anywhere on the page once; browsers block sound until then. |

---

# Part 2 — For the patient (short)

## Putting on the headset
1. Sit down on a chair. You stay seated for the whole session.
2. Put the headset on and adjust the strap until the picture is sharp. Wear it snugly, not tight.
3. Your therapist starts everything. You do not need to press anything.

## During the session
- Look around naturally. Your hands may appear as virtual hands.
- You move by looking where you want to go; you do not need to walk.
- Tell your therapist how you feel out loud. You may be asked for a number from 0 to 100 for how scared you feel.
- Breathe slowly. Feeling afraid is expected; it fades when you stay with it.

## If you want to stop
- **Say "stop"**: your therapist can end it immediately.
- Or **hold your wrist** (the emergency exit): you are taken to a calm resting room with a breathing exercise. This always works.
- Taking the headset off is always allowed too.

## After
Take a moment before you stand up. Tell your therapist what was hard and what went well.
