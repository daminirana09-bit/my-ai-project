// Reel "solvix-whatsapp-free" (~50 s): "Free Business Tools · Part 1" — WhatsApp Business auto-replies in 3 steps
// (business profile, greeting + away message, quick replies), in the Solvix logo colours (black + neon green).
// Style: big number card, 3-step tracker, app screens, chunky captions with highlight boxes, guide CTA.
// Facts: WhatsApp Business help ("Tools > Business profile", greeting + away message with expected response time,
// quick replies sent with a "/" shortcut). App screens are a generic chat-app mock-up for a demo shop, no logos.
// Voice: Piper "hi_IN-rohan-medium" (free, offline). Music + SFX: Mixkit free licences.
import React from "react";
import { Easing, Img, interpolate, staticFile, useVideoConfig } from "remotion";
import { brand as myBrand } from "../../brand";
import { type ReelProps } from "../../components";
import { LayoutProbe } from "../../components/probe";
import { SafeZones } from "../../components/SafeZones";
import { CL, FONT, LOGO, MONO, PhoneFrame, SolvixBackdrop, SoundTrack, SX, Tap, useA, type Cue } from "../../components/solvix";
import { timing } from "../../timing";
import words from "../../../public/reels/solvix-whatsapp-free/captions.words.json";

export const t = timing(words);
const at = (i: number) => t.at(i, 0);
export const durationInFrames = t.duration(0.9);
const LINES = [0, 9, 15, 19, 27, 30, 40, 58, 67, 83, 95, 107];
const L = (i: number) => (i < LINES.length ? at(LINES[i]) : durationInFrames);
const HI = new Set([4, 5, 8, 16, 17, 21, 22, 23, 25, 26, 28, 29, 33, 34, 41, 43, 44, 53, 63, 64, 68, 69, 71, 72, 79, 88, 89, 101, 108]);
const SERIF = "'Instrument Serif', serif";
const WA = "#1FAF38"; // chat-app green inside the mock-up

// ---------- header ----------
const Header: React.FC = () => (
  <div style={{ position: "absolute", left: 70, right: 130, top: 236, display: "flex", alignItems: "center", gap: 14, fontFamily: FONT }}>
    <Img src={staticFile(LOGO)} style={{ width: 62, height: 62 }} />
    <div>
      <div style={{ fontSize: 34, fontWeight: 800, color: SX.ink, letterSpacing: -0.5 }}>WhatsApp Business</div>
      <div style={{ fontSize: 18, fontFamily: MONO, color: SX.dim, letterSpacing: 1 }}>Free Business Tools · {myBrand.handle}</div>
    </div>
    <div style={{ marginLeft: "auto", background: SX.green, color: "#031003", fontFamily: MONO, fontWeight: 700, fontSize: 18, letterSpacing: 2, borderRadius: 8, padding: "6px 12px" }}>FREE · PART 1</div>
  </div>
);

// ---------- chunky captions: up to 3 words at a time, highlight boxes ----------
const chunks = (() => {
  const out: number[][] = [];
  for (let li = 0; li < LINES.length; li++) {
    const end = LINES[li + 1] ?? words.length;
    let cur: number[] = [];
    for (let i = LINES[li]; i < end; i++) {
      cur.push(i);
      const w = words[i].word;
      if (cur.length >= 3 || /[,.:?!—]$/.test(w) || i === end - 1) { out.push(cur); cur = []; }
    }
  }
  return out;
})();
const BigCaption: React.FC = () => {
  const { frame } = useA();
  const { fps } = useVideoConfig();
  const tt = frame / fps;
  let ci = -1;
  chunks.forEach((c, k) => { if (words[c[0]].start <= tt) ci = k; });
  if (ci < 0) return null;
  const c = chunks[ci];
  const last = words[c[c.length - 1]];
  if (ci === chunks.length - 1 && tt > last.end + 0.8) return null;
  return (
    <div data-el="title" data-kind="content" style={{ position: "absolute", left: 70, right: 130, top: 1150, height: 100, display: "flex", justifyContent: "center", alignItems: "center", gap: 16, fontFamily: FONT, fontWeight: 800, fontSize: 70, letterSpacing: -1 }}>
      {c.map((i) => {
        const w = words[i];
        const p = interpolate(tt - w.start, [0, 0.1], [0, 1], CL);
        const on = tt >= w.start;
        const box = HI.has(i);
        return (
          <span key={i} style={{ opacity: on ? 0.3 + 0.7 * p : 0, transform: `scale(${on ? 0.85 + 0.15 * p : 0.85})`, color: box ? "#031003" : SX.ink, background: box ? SX.green : "transparent", borderRadius: 12, padding: box ? "0 14px" : 0, whiteSpace: "nowrap", boxShadow: box ? `0 0 30px ${SX.green}66` : "none" }}>
            {w.word.replace(/[,.:?!—]+$/u, "")}
          </span>
        );
      })}
    </div>
  );
};

// ---------- main panel states ----------
const Panel: React.FC<{ from: number; to: number; name: string; children: React.ReactNode; enter?: "up" | "pop" }> = ({ from, to, name, children, enter = "up" }) => {
  const { frame, sp } = useA();
  if (frame < from - 3 || frame >= to) return null;
  const s = Math.min(1, sp(from - 3, { damping: 15, stiffness: 160, mass: 0.7 }));
  const out = interpolate(frame, [to - 5, to], [0, 1], CL);
  return (
    <div data-scene={name} style={{ position: "absolute", inset: 0, opacity: s * (1 - out), transform: enter === "up" ? `translateY(${(1 - s) * 80}px)` : `scale(${0.9 + 0.1 * s})` }}>
      {children}
    </div>
  );
};

const CounterCard: React.FC = () => {
  const { frame, sp } = useA();
  const n = Math.round(interpolate(frame, [6, at(8)], [0, 1248], { ...CL, easing: Easing.out(Easing.cubic) }));
  const free = frame >= at(8);
  return (
    <>
      <div data-el="card" data-kind="content" style={{ position: "absolute", left: 90, right: 150, top: 360, background: SX.card, border: `2px solid ${SX.line}`, borderRadius: 34, padding: "34px 40px 30px", textAlign: "center", fontFamily: FONT, boxShadow: `0 30px 80px rgba(0,0,0,.6), 0 0 80px ${SX.green}22` }}>
        <div style={{ fontFamily: MONO, fontSize: 22, letterSpacing: 4, color: SX.green }}>ROZ KA AUTO-REPLY</div>
        <div style={{ display: "flex", alignItems: "baseline", justifyContent: "center", gap: 14, marginTop: 6 }}>
          <span style={{ fontSize: 230, fontWeight: 800, color: SX.ink, letterSpacing: -10, lineHeight: 1 }}>24</span>
          <span style={{ fontSize: 120, fontWeight: 800, color: SX.green, lineHeight: 1 }}>×7</span>
        </div>
        <div style={{ fontFamily: SERIF, fontStyle: "italic", fontSize: 64, color: SX.ink, marginTop: -6 }}>jawab / din-raat</div>
        <div style={{ marginTop: 22, height: 14, borderRadius: 7, background: "#1A241D" }}>
          <div style={{ width: `${(n / 1248) * 100}%`, height: "100%", borderRadius: 7, background: SX.green, boxShadow: `0 0 16px ${SX.green}` }} />
        </div>
        <div style={{ display: "flex", justifyContent: "space-between", marginTop: 8, fontFamily: MONO, fontSize: 18, color: SX.dim }}><span>0</span><span>{n.toLocaleString("en-IN")} replies</span></div>
      </div>
      {free ? (
        <div data-el="sticker" data-kind="content" data-overlap-ok="card" style={{ position: "absolute", left: 400, top: 860, background: SX.green, color: "#031003", fontFamily: FONT, fontWeight: 800, fontSize: 52, letterSpacing: 2, borderRadius: 16, padding: "4px 30px", transform: `rotate(-4deg) scale(${Math.min(1, sp(at(8), { damping: 8, stiffness: 240, mass: 0.6 }))})`, boxShadow: `0 0 40px ${SX.green}88` }}>FREE</div>
      ) : null}
    </>
  );
};

// step tracker; big = centered card, small = row at the top of the panel
const STEP_NAMES = ["Profile", "Auto-reply", "Quick replies"];
const Tracker: React.FC<{ active: number; big?: boolean; at0?: number }> = ({ active, big, at0 = 0 }) => {
  const { frame, sp } = useA();
  const done = active >= 3;
  return (
    <div data-el="card" data-kind="content" style={{ position: "absolute", left: 90, right: 150, top: big ? 470 : 330, background: big ? SX.card : "transparent", border: big ? `2px solid ${SX.line}` : "none", borderRadius: 30, padding: big ? "40px 40px" : "0 20px", fontFamily: FONT }}>
      <div style={{ fontFamily: MONO, fontSize: big ? 24 : 18, letterSpacing: 4, color: done ? SX.green : SX.dim, marginBottom: big ? 30 : 10 }}>{done ? "SETUP DONE" : "SIRF 3 STEPS"}</div>
      <div style={{ position: "relative", display: "flex", justifyContent: "space-between" }}>
        <div style={{ position: "absolute", left: 40, right: 40, top: big ? 38 : 22, height: 4, background: SX.line }} />
        <div style={{ position: "absolute", left: 40, top: big ? 38 : 22, height: 4, width: `calc((100% - 80px) * ${Math.min(1, active / 2)})`, background: SX.green }} />
        {STEP_NAMES.map((n, k) => {
          const ok = k < active;
          const cur = k === active;
          const s = big ? Math.min(1, sp(at0 + k * 5, { damping: 10, stiffness: 220, mass: 0.6 })) : 1;
          const d = big ? 80 : 46;
          return (
            <div key={n} style={{ position: "relative", width: big ? 200 : 160, display: "flex", flexDirection: "column", alignItems: "center", transform: `scale(${s})` }}>
              <div style={{ width: d, height: d, borderRadius: "50%", display: "grid", placeItems: "center", background: ok ? SX.green : cur ? "#031003" : "#141C16", border: `3px solid ${ok || cur ? SX.green : SX.line}`, color: ok ? "#031003" : cur ? SX.green : SX.dim, fontWeight: 800, fontSize: big ? 36 : 22, boxShadow: cur ? `0 0 ${18 + Math.sin(frame / 4) * 6}px ${SX.green}` : "none" }}>{ok ? "✓" : k + 1}</div>
              <div style={{ marginTop: 10, fontSize: big ? 26 : 18, fontWeight: 700, color: ok || cur ? SX.ink : SX.dim, whiteSpace: "nowrap" }}>{n}</div>
            </div>
          );
        })}
      </div>
    </div>
  );
};

// ---------- phone screens (generic chat app, demo shop "Sharma Sweets") ----------
const PH = { x: 305, y: 440, w: 400, h: 690 };
const SW = PH.w - 24;
const AppTop: React.FC<{ title: string; back?: boolean }> = ({ title, back }) => (
  <div style={{ position: "absolute", left: 0, right: 0, top: 0, height: 104, background: WA, color: "#fff", fontFamily: FONT, display: "flex", alignItems: "flex-end", padding: "0 18px 14px", boxSizing: "border-box", gap: 10, fontSize: 24, fontWeight: 800 }}>
    {back ? <span>←</span> : null}{title}
  </div>
);
const Row: React.FC<{ y: number; label: string; value?: string; on?: boolean; show?: boolean; toggle?: boolean }> = ({ y, label, value, on, show = true, toggle }) => (
  <div style={{ position: "absolute", left: 18, right: 18, top: y, minHeight: 58, borderBottom: "1px solid #ECEEEA", fontFamily: FONT, display: "flex", alignItems: "center", justifyContent: "space-between", gap: 10 }}>
    <div>
      <div style={{ fontSize: 17, fontWeight: 800, color: "#141714" }}>{label}</div>
      {value ? <div style={{ fontSize: 15, color: show ? "#3B4A3E" : "#B9C0BA", marginTop: 2 }}>{show ? value : "—"}</div> : null}
    </div>
    {toggle ? (
      <div style={{ width: 50, height: 28, borderRadius: 14, background: on ? WA : "#D5D9D4", position: "relative" }}>
        <div style={{ position: "absolute", top: 3, left: on ? 25 : 3, width: 22, height: 22, borderRadius: "50%", background: "#fff" }} />
      </div>
    ) : null}
  </div>
);
const Bubble: React.FC<{ y: number; me?: boolean; text: string; meta: string; tag?: string; show: boolean; a?: number }> = ({ y, me, text, meta, tag, show, a = 0 }) => {
  const { sp } = useA();
  if (!show) return null;
  const s = Math.min(1, sp(a, { damping: 12, stiffness: 200, mass: 0.6 }));
  return (
    <div style={{ position: "absolute", top: y, [me ? "right" : "left"]: 14, maxWidth: SW - 90, background: me ? "#DCF8C6" : "#fff", borderRadius: 14, padding: "8px 12px", fontFamily: FONT, fontSize: 16, color: "#141714", boxShadow: "0 1px 2px rgba(0,0,0,.15)", transform: `scale(${s})`, transformOrigin: me ? "right top" : "left top", whiteSpace: "pre-line" }}>
      {tag ? <div style={{ fontSize: 12, fontWeight: 800, color: WA, marginBottom: 2 }}>{tag}</div> : null}
      {text}
      <div style={{ fontSize: 11, color: "#7B867D", textAlign: "right", marginTop: 3 }}>{meta}</div>
    </div>
  );
};
const RingBox: React.FC<{ x: number; y: number; w: number; h: number; a: number }> = ({ x, y, w, h, a }) => {
  const { frame } = useA();
  if (frame < a) return null;
  return <div style={{ position: "absolute", left: x, top: y, width: w, height: h, borderRadius: 12, border: `4px solid ${SX.green}`, background: `${SX.green}1A`, boxSizing: "border-box", opacity: interpolate(frame - a, [0, 5], [0, 1], CL), boxShadow: `0 0 20px ${SX.green}88` }} />;
};

const HomeScreen: React.FC = () => {
  const { frame } = useA();
  return (
    <div style={{ position: "absolute", inset: 0, background: "#fff" }}>
      <AppTop title="Business" />
      <div style={{ position: "absolute", left: 0, right: 0, top: 104, height: 50, background: WA, display: "flex", fontFamily: FONT, fontSize: 16, fontWeight: 800, color: "#E7F8EA" }}>
        {["Chats", "Updates", "Tools"].map((x) => <div key={x} style={{ flex: 1, display: "grid", placeItems: "center", borderBottom: x === "Chats" ? "4px solid #fff" : "none", color: x === "Chats" ? "#fff" : undefined }}>{x}</div>)}
      </div>
      {[["Rohit", "Kaju katli ka rate?"], ["Neha", "Sunday khula hai?"], ["Amit", "Order ready hai?"], ["Priya", "Location bhej do"]].map(([n, m], k) => (
        <div key={n} style={{ position: "absolute", left: 16, right: 16, top: 172 + k * 78, display: "flex", alignItems: "center", gap: 12, fontFamily: FONT }}>
          <div style={{ width: 52, height: 52, borderRadius: "50%", background: ["#F6C9A8", "#B8D8F2", "#C9E8C0", "#F2C2D4"][k] }} />
          <div style={{ flex: 1 }}>
            <div style={{ fontSize: 18, fontWeight: 800, color: "#141714" }}>{n}</div>
            <div style={{ fontSize: 15, color: "#6E766F" }}>{m}</div>
          </div>
          <div style={{ width: 24, height: 24, borderRadius: "50%", background: WA, color: "#fff", fontSize: 13, fontWeight: 800, display: "grid", placeItems: "center" }}>{k + 1}</div>
        </div>
      ))}
      <RingBox x={8} y={160} w={SW - 16} h={320} a={at(17)} />
    </div>
  );
};

const ProfileScreen: React.FC = () => {
  const { frame } = useA();
  return (
    <div style={{ position: "absolute", inset: 0, background: "#fff" }}>
      <AppTop title="Business profile" back />
      <div style={{ position: "absolute", left: 0, right: 0, top: 104, height: 120, background: "#F3F6F2", display: "flex", alignItems: "center", gap: 14, padding: "0 18px", fontFamily: FONT }}>
        <div style={{ width: 76, height: 76, borderRadius: "50%", background: "#FFD8A8", display: "grid", placeItems: "center", fontSize: 30, fontWeight: 800, color: "#8A4B12" }}>SS</div>
        <div><div style={{ fontSize: 22, fontWeight: 800, color: "#141714" }}>Sharma Sweets</div><div style={{ fontSize: 15, color: "#6E766F" }}>Mithai shop · demo</div></div>
      </div>
      <Row y={240} label="Business hours" value="Mon–Sat · 10 AM – 9 PM" show={frame >= at(35)} />
      <Row y={318} label="Address" value="Shop 12, Main Bazaar" show={frame >= at(36)} />
      <Row y={396} label="Website" value="sharmasweets.in" show={frame >= at(38)} />
      <Row y={474} label="Category" value="Food & sweets" />
      <RingBox x={8} y={232} w={SW - 16} h={80} a={at(35)} />
      <RingBox x={8} y={388} w={SW - 16} h={80} a={at(38)} />
    </div>
  );
};

const GreetScreen: React.FC = () => {
  const { frame } = useA();
  const away = frame >= at(51);
  return (
    <div style={{ position: "absolute", inset: 0, background: "#fff" }}>
      <AppTop title="Tools" back />
      <Row y={120} label="Greeting message" value="Naye customer ko welcome" toggle on={frame >= at(41) + 6} />
      <Row y={200} label="Away message" value={away ? "Outside of business hours" : "Off"} toggle on={away} />
      <div style={{ position: "absolute", left: 0, right: 0, top: 290, bottom: 0, background: "#ECE5DD" }}>
        <div style={{ position: "absolute", left: 0, right: 0, top: 10, textAlign: "center", fontFamily: MONO, fontSize: 12, color: "#6E766F" }}>{away ? "11:48 PM · shop band" : "Naya customer"}</div>
        <Bubble y={40} text={away ? "Bhaiya kal 5 kilo order chahiye" : "Hi, mithai ka order lena hai"} meta={away ? "11:48 PM" : "6:10 PM"} show a={away ? at(51) : at(47)} />
        <Bubble y={110} me tag={away ? "AWAY MESSAGE" : "GREETING"} text={away ? "Namaste! Abhi shop band hai.\nKal subah 10 baje tak jawab denge 🙏" : "Namaste! Sharma Sweets mein\naapka swagat hai 😊"} meta={away ? "11:48 PM ✓✓" : "6:10 PM ✓✓"} show={frame >= (away ? at(53) : at(49))} a={away ? at(53) : at(49)} />
      </div>
      <RingBox x={8} y={112} w={SW - 16} h={74} a={at(44)} />
    </div>
  );
};

const AwayScreen: React.FC = () => (
  <div style={{ position: "absolute", inset: 0, background: "#fff" }}>
    <AppTop title="Away message" back />
    <Row y={120} label="Send away message" toggle on />
    <Row y={190} label="Schedule" value="Outside of business hours" />
    <Row y={268} label="Recipients" value="Everyone" />
    <div style={{ position: "absolute", left: 18, right: 18, top: 360, borderRadius: 14, background: "#F3F6F2", padding: 16, fontFamily: FONT, fontSize: 19, color: "#141714", lineHeight: 1.4 }}>
      Namaste! Abhi shop band hai. <b style={{ background: "#D7F5D2" }}>Kal subah 10 baje tak jawab denge.</b> 🙏
    </div>
    <RingBox x={10} y={352} w={SW - 20} h={140} a={at(63)} />
  </div>
);

const QuickScreen: React.FC = () => {
  const { frame } = useA();
  const typed = "/rate".slice(0, Math.round(interpolate(frame, [at(71), at(72) + 4], [0, 5], CL)));
  const sent = frame >= at(78);
  return (
    <div style={{ position: "absolute", inset: 0, background: "#ECE5DD" }}>
      <AppTop title="Rohit" back />
      <Bubble y={124} text="Bhaiya kaju katli aur rasgulla ka rate?" meta="5:02 PM" show />
      <Bubble y={196} me tag="QUICK REPLY · /rate" text={"Rate list 🍬\nKaju katli – ₹1,000/kg\nRasgulla – ₹400/kg\nSamosa – ₹20/pc\nHome delivery available"} meta="5:02 PM ✓✓" show={sent} a={at(78)} />
      {!sent && frame >= at(72) ? (
        <div style={{ position: "absolute", left: 14, right: 14, bottom: 82, background: "#fff", borderRadius: 14, padding: "10px 14px", fontFamily: FONT, boxShadow: "0 4px 14px rgba(0,0,0,.15)" }}>
          <div style={{ fontSize: 13, fontFamily: MONO, color: WA }}>QUICK REPLIES</div>
          {[["/rate", "Rate list 🍬 Kaju katli – ₹1,000/kg…"], ["/timing", "Mon–Sat 10 AM – 9 PM"]].map(([k, v]) => <div key={k} style={{ fontSize: 16, marginTop: 6 }}><b>{k}</b> <span style={{ color: "#6E766F" }}>{v}</span></div>)}
        </div>
      ) : null}
      <div style={{ position: "absolute", left: 10, right: 10, bottom: 12, height: 58, borderRadius: 29, background: "#fff", display: "flex", alignItems: "center", padding: "0 18px", fontFamily: FONT, fontSize: 20, color: typed ? "#141714" : "#9AA39C", fontWeight: typed ? 800 : 400 }}>
        {sent ? "Message" : typed || "Message"}
        <div style={{ marginLeft: "auto", width: 42, height: 42, borderRadius: "50%", background: WA, color: "#fff", display: "grid", placeItems: "center", fontSize: 20 }}>➤</div>
      </div>
      <Tap x={SW - 40} y={676 - 41} at={at(77)} />
    </div>
  );
};

const NightScreen: React.FC = () => (
  <div style={{ position: "absolute", inset: 0, background: "#0F1A14" }}>
    <div style={{ position: "absolute", left: 0, right: 0, top: 70, textAlign: "center", fontFamily: FONT, color: "#fff" }}>
      <div style={{ fontSize: 60 }}>🌙</div>
      <div style={{ fontFamily: MONO, fontSize: 18, color: "#9FB5A5", marginTop: 6 }}>2:14 AM · aap so rahe ho</div>
    </div>
    <div style={{ position: "absolute", left: 0, right: 0, top: 230, bottom: 0, background: "#ECE5DD", borderRadius: "24px 24px 0 0" }}>
      <Bubble y={24} text="Kal subah 20 dabba chahiye" meta="2:14 AM" show a={at(85)} />
      <Bubble y={96} me tag="AUTO REPLY" text={"Namaste! Abhi shop band hai.\nKal subah 10 baje tak jawab denge 🙏"} meta="2:14 AM ✓✓" show a={at(88)} />
      <Bubble y={200} text="Theek hai 👍" meta="2:15 AM" show a={at(92)} />
    </div>
  </div>
);

type Scr = { from: number; C: React.FC };
const PHONES: { name: string; from: number; to: number; step: number; screens: Scr[] }[] = [
  { name: "app", from: L(2), to: L(4), step: -1, screens: [{ from: L(2), C: HomeScreen }] },
  { name: "step-1", from: L(5), to: L(6), step: 0, screens: [{ from: L(5), C: ProfileScreen }] },
  { name: "step-2", from: L(6), to: L(8), step: 1, screens: [{ from: L(6), C: GreetScreen }, { from: L(7), C: AwayScreen }] },
  { name: "step-3", from: L(8), to: L(9), step: 2, screens: [{ from: L(8), C: QuickScreen }] },
  { name: "done", from: L(9), to: L(10), step: 3, screens: [{ from: L(9), C: NightScreen }] },
];
const Phone: React.FC<{ p: (typeof PHONES)[number] }> = ({ p }) => {
  const { frame } = useA();
  let idx = 0;
  p.screens.forEach((s, i) => { if (frame >= s.from) idx = i; });
  return (
    <Panel from={p.from} to={p.to} name={p.name}>
      {p.step >= 0 ? <Tracker active={p.step} /> : null}
      <PhoneFrame x={PH.x} y={p.step >= 0 ? PH.y : 360} w={PH.w} h={PH.h} screenBg="#fff">
        {p.screens.map((s, i) => (i < idx - 1 || i > idx ? null : (
          <div key={i} style={{ position: "absolute", inset: 0, opacity: i === idx ? interpolate(frame - s.from, [0, 6], [0, 1], CL) : 1 }}><s.C /></div>
        )))}
      </PhoneFrame>
    </Panel>
  );
};

// ---------- bottom summary card ----------
const Foot: React.FC<{ from: number; to: number; children: React.ReactNode }> = ({ from, to, children }) => {
  const { frame, sp } = useA();
  if (frame < from || frame >= to) return null;
  const s = Math.min(1, sp(from, { damping: 13, stiffness: 190, mass: 0.6 }));
  const out = interpolate(frame, [to - 5, to], [0, 1], CL);
  return (
    <div data-el="sticker" data-kind="content" style={{ position: "absolute", left: 130, right: 190, top: 1282, height: 104, borderRadius: 24, background: SX.card, border: `2px solid ${SX.line}`, display: "flex", alignItems: "center", gap: 18, padding: "0 24px", fontFamily: FONT, color: SX.ink, opacity: s * (1 - out), transform: `translateY(${(1 - s) * 30}px)`, boxSizing: "border-box" }}>
      {children}
    </div>
  );
};
const Num: React.FC<{ n: string }> = ({ n }) => <div style={{ width: 52, height: 52, borderRadius: 14, background: SX.green, color: "#031003", display: "grid", placeItems: "center", fontWeight: 800, fontSize: 28, flexShrink: 0 }}>{n}</div>;
const FootText: React.FC<{ a: string; b: string }> = ({ a, b }) => (
  <div style={{ flex: 1, minWidth: 0 }}>
    <div style={{ fontSize: 28, fontWeight: 800, whiteSpace: "nowrap" }}>{a}</div>
    <div style={{ fontSize: 18, color: SX.dim, fontFamily: MONO, whiteSpace: "nowrap" }}>{b}</div>
  </div>
);
const Strike: React.FC<{ text: string; a: number }> = ({ text, a }) => {
  const { frame } = useA();
  const k = interpolate(frame - a, [4, 12], [0, 100], CL);
  return (
    <div style={{ position: "relative", flex: 1, height: 64, borderRadius: 14, border: `2px solid ${SX.line}`, display: "flex", alignItems: "center", justifyContent: "center", gap: 10, fontSize: 26, fontWeight: 700, color: SX.dim, opacity: frame >= a ? 1 : 0.15 }}>
      {text} <span style={{ color: SX.red, opacity: k / 100 }}>✕</span>
      <div style={{ position: "absolute", left: 24, top: "50%", height: 3, width: `calc((100% - 48px) * ${k / 100})`, background: SX.red }} />
    </div>
  );
};
const Feet: React.FC = () => (
  <>
    <Foot from={L(1)} to={L(3)}><Strike text="Fees" a={at(11)} /><Strike text="Software" a={at(14)} /></Foot>
    <Foot from={L(3)} to={L(5)}><Img src={staticFile(LOGO)} style={{ width: 56, height: 56 }} /><FootText a="Free Business Tools" b="Solvix series" /><div style={{ background: SX.green, color: "#031003", fontWeight: 800, fontSize: 22, borderRadius: 10, padding: "6px 14px" }}>PART 1</div></Foot>
    <Foot from={L(5)} to={L(6)}><Num n="1" /><FootText a="Business profile" b="timing · address · website" /></Foot>
    <Foot from={L(6)} to={L(8)}><Num n="2" /><FootText a="Greeting + away message" b="offline ho tab bhi reply" /></Foot>
    <Foot from={L(8)} to={L(9)}><Num n="3" /><FootText a="Quick replies" b="/rate · /timing · /location" /></Foot>
    <Foot from={L(9)} to={L(10)}><div style={{ fontSize: 40 }}>💸</div><FootText a="Total cost" b="app free · koi plan nahi" /><div style={{ fontSize: 48, fontWeight: 800, color: SX.green }}>₹0</div></Foot>
  </>
);

// ---------- CTA ----------
const Guide: React.FC = () => {
  const { frame, sp } = useA();
  const from = L(10);
  if (frame < from - 3) return null;
  const items = ["Business profile", "Greeting + away message", "Quick replies (/rate)"];
  const typed = "FREE".slice(0, Math.round(interpolate(frame, [at(100), at(101) + 6], [0, 4], CL)));
  const part2 = frame >= L(11);
  return (
    <div data-scene="cta" style={{ position: "absolute", inset: 0, opacity: Math.min(1, sp(from - 3)) }}>
      <div style={{ position: "absolute", left: 70, right: 130, top: 330, textAlign: "center", fontFamily: FONT, fontWeight: 800, fontSize: 60, color: SX.ink }}>
        Full setup <span style={{ fontFamily: SERIF, fontStyle: "italic", fontWeight: 400, color: SX.green }}>guide</span> chahiye?
      </div>
      <div data-el="card" data-kind="content" style={{ position: "absolute", left: 110, right: 170, top: 440, background: SX.card, border: `2px solid ${SX.line}`, borderRadius: 30, padding: "26px 30px", fontFamily: FONT, color: SX.ink }}>
        <div style={{ display: "flex", alignItems: "center", gap: 14 }}>
          <Img src={staticFile(LOGO)} style={{ width: 54, height: 54 }} />
          <div style={{ flex: 1 }}><div style={{ fontSize: 30, fontWeight: 800 }}>Setup guide</div><div style={{ fontSize: 18, fontFamily: MONO, color: SX.dim }}>WhatsApp Business · auto-reply</div></div>
          <div style={{ background: SX.green, color: "#031003", fontWeight: 800, fontSize: 20, borderRadius: 8, padding: "4px 12px" }}>FREE</div>
        </div>
        {items.map((x, k) => {
          const on = frame >= from + 6 + k * 6;
          return (
            <div key={x} style={{ display: "flex", alignItems: "center", gap: 14, marginTop: 18, fontSize: 26, fontWeight: 700, opacity: on ? 1 : 0.25 }}>
              <Num n={String(k + 1)} /><span style={{ flex: 1 }}>{x}</span><span style={{ color: SX.green, fontSize: 30 }}>{on ? "✓" : ""}</span>
            </div>
          );
        })}
      </div>
      {part2 ? (
        <div data-el="sticker" data-kind="content" style={{ position: "absolute", left: 110, right: 170, top: 860, background: SX.card, border: `2px solid ${SX.green}88`, borderRadius: 24, padding: "18px 24px", display: "flex", alignItems: "center", gap: 16, fontFamily: FONT, color: SX.ink, transform: `scale(${Math.min(1, sp(L(11)))})` }}>
          <div style={{ fontSize: 40 }}>📅</div>
          <div style={{ flex: 1 }}><div style={{ fontSize: 28, fontWeight: 800 }}>Free Business Tools · Part 2</div><div style={{ fontSize: 18, color: SX.dim, fontFamily: MONO }}>jaldi aa raha hai</div></div>
          <div style={{ background: frame >= at(111) + 6 ? SX.card : SX.green, color: frame >= at(111) + 6 ? SX.green : "#031003", border: `2px solid ${SX.green}`, fontWeight: 800, fontSize: 24, borderRadius: 12, padding: "8px 16px" }}>{frame >= at(111) + 6 ? "Following ✓" : "+ Follow"}</div>
        </div>
      ) : null}
      <div data-el="sticker" data-kind="content" style={{ position: "absolute", left: 130, right: 190, top: 1282, height: 104, borderRadius: 24, background: SX.card, border: `2px solid ${SX.green}`, display: "flex", alignItems: "center", gap: 16, padding: "0 24px", fontFamily: FONT, color: SX.ink, boxSizing: "border-box", boxShadow: `0 0 40px ${SX.green}44` }}>
        <div style={{ flex: 1 }}>
          <div style={{ fontSize: 16, fontFamily: MONO, color: SX.green, letterSpacing: 3 }}>COMMENT KARO</div>
          <div style={{ fontSize: 30, fontWeight: 800 }}>Comment <span style={{ background: SX.green, color: "#031003", borderRadius: 8, padding: "0 10px" }}>“{typed || "…"}”</span></div>
        </div>
        <div style={{ fontSize: 18, color: SX.dim, fontFamily: MONO, textAlign: "right" }}>guide seedha<br />DM mein</div>
      </div>
    </div>
  );
};

// ---------- sound ----------
const SFX: Cue[] = [
  { at: 2, name: "impact", vol: 0.35 },
  { at: 6, name: "typing", vol: 0.18, len: 40 },
  { at: at(8), name: "stamp", vol: 0.5 },
  ...[1, 2, 3, 4, 5, 6, 8, 9, 10, 11].map((i) => ({ at: L(i) - 3, name: "whoosh", vol: 0.28 })),
  ...[at(11) + 4, at(14) + 4].map((a) => ({ at: a, name: "buzz", vol: 0.2 })),
  { at: at(17), name: "tick", vol: 0.3 },
  ...[0, 1, 2].map((k) => ({ at: L(4) + k * 5, name: "pop", vol: 0.35 })),
  ...[35, 36, 38].map((i) => ({ at: at(i), name: "pop", vol: 0.3 })),
  { at: at(41) + 6, name: "click", vol: 0.45 },
  { at: at(49), name: "message", vol: 0.45 },
  { at: at(51), name: "click", vol: 0.45 },
  { at: at(53), name: "message", vol: 0.45 },
  { at: L(7), name: "ui", vol: 0.4 },
  { at: at(63), name: "tick", vol: 0.3 },
  { at: at(71), name: "typing", vol: 0.3, len: 18 },
  { at: at(77), name: "click", vol: 0.5 },
  { at: at(78), name: "message", vol: 0.55 },
  ...[at(85), at(88), at(92)].map((a) => ({ at: a, name: "message", vol: 0.4 })),
  { at: L(9) + 10, name: "success", vol: 0.4 },
  ...[0, 1, 2].map((k) => ({ at: L(10) + 6 + k * 6, name: "tick", vol: 0.35 })),
  { at: at(100), name: "typing", vol: 0.3, len: 20 },
  { at: L(11), name: "pop", vol: 0.4 },
  { at: at(111) + 6, name: "success", vol: 0.4 },
];

export const Reel: React.FC<ReelProps> = ({ debugSafeZones, probe }) => (
  <div style={{ position: "absolute", inset: 0, overflow: "hidden" }}>
    <SolvixBackdrop glowY={45} />
    <SoundTrack voice="reels/solvix-whatsapp-free/vo.wav" music="music/hiphop-02.mp3" words={words} cues={SFX} duration={durationInFrames} musicVol={0.16} />
    <Header />
    <Panel from={0} to={L(2)} name="hook" enter="pop"><CounterCard /></Panel>
    <Panel from={L(4)} to={L(5)} name="steps" enter="pop"><Tracker active={0} big at0={L(4)} /></Panel>
    {PHONES.map((p) => <Phone key={p.name} p={p} />)}
    <Guide />
    <Feet />
    <BigCaption />
    {debugSafeZones ? <SafeZones /> : null}
    {probe ? <LayoutProbe /> : null}
  </div>
);
