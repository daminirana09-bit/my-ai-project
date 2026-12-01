// Reel "solvix-lead-night" (~60 s, 1080x1920): a story reel — an IndiaMART enquiry at 8:45 PM goes to two companies;
// the competitor's CRM puts it in front of the right rep that minute and they win the order before 9; yours waits in
// email/Excel till 10:30 AM -> "Sorry sir". Then the replay with Solvix CRM, on REAL CRM screens (lead with IndiaMART
// tag, new-lead alerts, after-hours WhatsApp auto reply in the client's language, morning follow-up list).
// No AI-calling claim: the CRM does not call. Solvix logo colours (black + neon green).
// Voice: Piper "hi_IN-rohan-medium" (free, offline) for now; George (ElevenLabs) when credits allow:
//   npm run voice:timed -- solvix-lead-night --voice JBFqnCBsd6RMkjVDRZzb
import React from "react";
import { Easing, Img, interpolate, staticFile, useVideoConfig } from "remotion";
import { brand as myBrand } from "../../brand";
import { type ReelProps } from "../../components";
import { LayoutProbe } from "../../components/probe";
import { SafeZones } from "../../components/SafeZones";
import { CL, FONT, LOGO, MONO, PhoneFrame, SolvixBackdrop, SoundTrack, SX, useA, type Cue } from "../../components/solvix";
import { timing } from "../../timing";
import words from "../../../public/reels/solvix-lead-night/captions.words.json";

export const t = timing(words);
const at = (i: number) => t.at(i, 0);
export const durationInFrames = t.duration(0.85);
const LINES = [0, 16, 30, 36, 51, 66, 77, 84, 91, 105, 116, 122, 129];
const L = (i: number) => (i < LINES.length ? at(LINES[i]) : durationInFrames);
const W = words as { word: string; start: number; end: number }[];
const G = SX.green;
const shot = (n: string) => staticFile(`reels/solvix-crm/shots/${n}.jpg`);

// ---------- story beats: kicker, two-line head, ghost time, top-right clock ----------
type Beat = { at: number; kick: string; a: string; b: string; ghost: string; clock: string; bad?: boolean };
const BEATS: Beat[] = [
  { at: 0, kick: "Aaj subah · follow-up call", a: "“Sorry sir…”", b: "Order gaya.", ghost: "10:30", clock: "AAJ · 10:30 AM", bad: true },
  { at: at(5), kick: "13 ghante 45 min baad", a: "Subah 10:30.", b: "Kal raat ki enquiry.", ghost: "10:30", clock: "AAJ · 10:30 AM", bad: true },
  { at: L(1), kick: "Rewind · kal raat", a: "8:45 PM.", b: "Ek enquiry, do companies.", ghost: "8:45", clock: "KAL · 8:45 PM" },
  { at: L(3), kick: "Competitor", a: "Usi minute.", b: "Sahi rep, alert ke saath.", ghost: "8:45", clock: "KAL · 8:46 PM" },
  { at: L(4), kick: "Competitor", a: "9 baje se pehle.", b: "Order pakka.", ghost: "8:58", clock: "KAL · 8:58 PM" },
  { at: L(5), kick: "Aur aap?", a: "Aapki enquiry?", b: "Excel mein.", ghost: "9:00", clock: "KAL · 9:00 PM", bad: true },
  { at: L(6), kick: "Asli fark", a: "Mehnat nahi.", b: "System.", ghost: "13h", clock: "AAJ · 10:30 AM" },
  { at: L(7), kick: "Replay · 8:45 PM", a: "Solvix CRM ke saath", b: "kahani ulti.", ghost: "8:45", clock: "REPLAY · 8:45 PM" },
  { at: L(8), kick: "Replay · 8:45 PM", a: "Lead turant CRM mein.", b: "Sahi rep, alert.", ghost: "8:45", clock: "REPLAY · 8:45 PM" },
  { at: L(9), kick: "Replay · 11:07 PM", a: "Raat ko WhatsApp?", b: "Uski bhasha mein reply.", ghost: "11:07", clock: "REPLAY · 11:07 PM" },
  { at: L(10), kick: "Agli subah · 9:30 AM", a: "Sabse pehle", b: "follow-up list.", ghost: "9:30", clock: "AAJ · 9:30 AM" },
  { at: L(11), kick: "Agli subah", a: "“Sorry sir”?", b: "Kabhi nahi.", ghost: "9:30", clock: "AAJ · 9:31 AM" },
  { at: L(12), kick: "Aapki baari", a: "Raat 8 ke baad", b: "aapki leads?", ghost: "8 PM", clock: "AAJ RAAT · 8 PM+" },
  { at: at(140), kick: "Demo dekhna hai?", a: "Comment", b: "“CRM”.", ghost: "CRM", clock: "ABHI" },
];
const useBeat = () => {
  const { frame } = useA();
  let k = 0;
  BEATS.forEach((b, i) => { if (frame >= b.at) k = i; });
  return { b: BEATS[k], k };
};

const TopBar: React.FC = () => {
  const { b } = useBeat();
  return (
    <div style={{ position: "absolute", left: 70, right: 130, top: 236, display: "flex", justifyContent: "space-between", fontFamily: MONO, fontSize: 20, letterSpacing: 3, color: SX.dim }}>
      <span><span style={{ color: G }}>●</span> INDIAMART LEAD · PHARMA</span>
      <span style={{ color: b.bad ? SX.red : SX.ink }}>{b.clock}</span>
    </div>
  );
};

const Head: React.FC = () => {
  const { frame } = useA();
  const { b } = useBeat();
  const p = interpolate(frame - b.at, [0, 8], [0, 1], { ...CL, easing: Easing.out(Easing.cubic) });
  return (
    <>
      <div style={{ position: "absolute", left: 40, right: 100, top: 250, textAlign: "center", fontFamily: FONT, fontWeight: 800, fontSize: 290, letterSpacing: -12, color: "transparent", WebkitTextStroke: `3px ${G}22`, lineHeight: 1 }}>{b.ghost}</div>
      <div data-el="title" data-kind="content" style={{ position: "absolute", left: 70, right: 130, top: 300, textAlign: "center", fontFamily: FONT }}>
        <div style={{ fontSize: 26, color: SX.dim, opacity: p }}>{b.kick}</div>
        <div style={{ fontSize: b.a.length > 18 ? 62 : 76, fontWeight: 800, color: SX.ink, letterSpacing: -2, lineHeight: 1.05, marginTop: 6, opacity: p, transform: `translateY(${(1 - p) * 14}px)` }}>{b.a}</div>
        <div style={{ fontSize: b.b.length > 18 ? 62 : 76, fontWeight: 800, color: b.bad ? SX.red : G, letterSpacing: -2, lineHeight: 1.05, opacity: p, transform: `translateY(${(1 - p) * 20}px)`, whiteSpace: "nowrap" }}>{b.b}</div>
      </div>
    </>
  );
};

// ---------- bottom caption pill: up to 4 words, the current one boxed ----------
const CHUNKS = (() => {
  const out: number[][] = [];
  for (let li = 0; li < LINES.length; li++) {
    const end = LINES[li + 1] ?? W.length;
    let cur: number[] = [];
    for (let i = LINES[li]; i < end; i++) {
      cur.push(i);
      if (cur.length >= 4 || /[,.:?!—]$|"$/.test(W[i].word) || i === end - 1) { out.push(cur); cur = []; }
    }
  }
  return out;
})();
const CaptionPill: React.FC = () => {
  const { frame } = useA();
  const { fps } = useVideoConfig();
  const tt = frame / fps;
  let ci = -1;
  CHUNKS.forEach((c, k) => { if (W[c[0]].start <= tt) ci = k; });
  if (ci < 0) return null;
  const c = CHUNKS[ci];
  let cur = c[0];
  c.forEach((i) => { if (W[i].start <= tt) cur = i; });
  return (
    <div data-el="sticker" data-kind="content" style={{ position: "absolute", left: 70, right: 130, top: 1420, display: "flex", justifyContent: "center" }}>
      <div style={{ display: "flex", gap: 10, alignItems: "center", background: "#0B100C", border: `2px solid ${SX.line}`, borderRadius: 18, padding: "12px 22px", fontFamily: FONT, fontWeight: 800, fontSize: 40, color: SX.ink, boxShadow: "0 14px 40px rgba(0,0,0,.6)", whiteSpace: "nowrap" }}>
        {c.map((i) => (
          <span key={i} style={{ background: i === cur ? G : "transparent", color: i === cur ? "#031003" : i < cur ? SX.ink : SX.dim, borderRadius: 8, padding: "0 8px" }}>{W[i].word.replace(/^"|[,.:?!—"]+$/gu, "")}</span>
        ))}
      </div>
    </div>
  );
};

// ---------- scene helpers ----------
const Scene: React.FC<{ from: number; to: number; name: string; children: React.ReactNode }> = ({ from, to, name, children }) => {
  const { frame, sp } = useA();
  if (frame < from - 3 || frame >= to) return null;
  const s = Math.min(1, sp(from - 3, { damping: 15, stiffness: 160, mass: 0.7 }));
  const o = interpolate(frame, [to - 5, to], [1, 0], CL);
  return (
    <div data-scene={name} style={{ position: "absolute", inset: 0, opacity: s * o, transform: `translateY(${(1 - s) * 60}px)` }}>
      {children}
    </div>
  );
};
const Card: React.FC<{ x: number; y: number; w: number; children: React.ReactNode; style?: React.CSSProperties; probe?: boolean }> = ({ x, y, w, children, style, probe = true }) => (
  <div {...(probe ? { "data-el": "card", "data-kind": "content" } : {})} style={{ position: "absolute", left: x, top: y, width: w, background: SX.card, border: `2px solid ${SX.line}`, borderRadius: 26, padding: "22px 26px", fontFamily: FONT, color: SX.ink, boxSizing: "border-box", boxShadow: "0 24px 60px rgba(0,0,0,.55)", ...style }}>{children}</div>
);
const Pop: React.FC<{ a: number; children: React.ReactNode; style?: React.CSSProperties }> = ({ a, children, style }) => {
  const { frame, sp } = useA();
  if (frame < a) return null;
  const s = Math.min(1, sp(a, { damping: 11, stiffness: 220, mass: 0.6 }));
  return <div style={{ transform: `scale(${s})`, transformOrigin: "left center", ...style }}>{children}</div>;
};
const Row: React.FC<{ icon: string; text: string; tone?: string; sub?: string }> = ({ icon, text, tone = SX.ink, sub }) => (
  <div style={{ display: "flex", alignItems: "center", gap: 12, marginTop: 14, padding: "12px 14px", borderRadius: 14, background: "#121A14", border: `1px solid ${SX.line}` }}>
    <span style={{ fontSize: 26 }}>{icon}</span>
    <div style={{ flex: 1, minWidth: 0 }}>
      <div style={{ fontSize: 24, fontWeight: 800, color: tone, whiteSpace: "nowrap" }}>{text}</div>
      {sub ? <div style={{ fontSize: 16, fontFamily: MONO, color: SX.dim }}>{sub}</div> : null}
    </div>
  </div>
);
const Stamp: React.FC<{ a: number; text: string; color: string; x: number; y: number }> = ({ a, text, color, x, y }) => {
  const { frame, sp } = useA();
  if (frame < a) return null;
  return <div style={{ position: "absolute", left: x, top: y, transform: `rotate(-8deg) scale(${1.6 - 0.6 * Math.min(1, sp(a, { damping: 9, stiffness: 260, mass: 0.6 }))})`, border: `6px solid ${color}`, color, borderRadius: 14, padding: "4px 18px", fontFamily: FONT, fontWeight: 800, fontSize: 48, letterSpacing: 3, background: "rgba(5,8,6,.85)", whiteSpace: "nowrap" }}>{text}</div>;
};

// ---------- 1: the call ----------
const CallScene: React.FC = () => {
  const { frame } = useA();
  return (
    <Scene from={0} to={at(5)} name="call">
      <PhoneFrame x={330} y={650} w={360} h={640} screenBg="#111814">
        <div style={{ position: "absolute", inset: 0, fontFamily: FONT, color: "#fff", textAlign: "center" }}>
          <div style={{ marginTop: 90, fontSize: 18, color: "#9FB5A5", fontFamily: MONO }}>calling · 10:30 AM</div>
          <div style={{ marginTop: 10, fontSize: 34, fontWeight: 800 }}>Sharma Medicos</div>
          <div style={{ fontSize: 16, color: "#9FB5A5" }}>IndiaMART enquiry · PCM 650</div>
          <div style={{ display: "flex", justifyContent: "center", gap: 4, marginTop: 40, height: 50, alignItems: "center" }}>
            {Array.from({ length: 22 }, (_, k) => <div key={k} style={{ width: 5, borderRadius: 3, background: G, height: 8 + Math.abs(Math.sin(frame / 3 + k)) * 36 }} />)}
          </div>
          <div style={{ margin: "40px 24px 0", background: "#1B261E", borderRadius: 16, padding: "14px 16px", fontSize: 22, textAlign: "left" }}>“Sorry sir, maine kal raat hi doosri company ko order de diya.”</div>
          <div style={{ position: "absolute", left: "50%", bottom: 50, width: 80, height: 80, marginLeft: -40, borderRadius: "50%", background: SX.red, display: "grid", placeItems: "center", fontSize: 34 }}>✆</div>
        </div>
      </PhoneFrame>
      <Stamp a={at(2)} text="ORDER LOST" color={SX.red} x={560} y={1170} />
    </Scene>
  );
};

// ---------- 2: the lead card, 13h 45m ----------
const LeadCard: React.FC = () => (
  <Scene from={at(5)} to={L(1)} name="late">
    <Card x={130} y={700} w={760}>
      <div style={{ display: "flex", justifyContent: "space-between", fontFamily: MONO, fontSize: 18, color: SX.dim }}><span>IndiaMART · enquiry</span><span style={{ color: SX.red }}>LOST</span></div>
      <div style={{ fontSize: 36, fontWeight: 800, marginTop: 8 }}>Sharma Medicos</div>
      <div style={{ fontSize: 20, color: SX.dim }}>PCM 650 · 50 boxes · rate + MOQ chahiye</div>
      <Pop a={at(11)}><Row icon="📥" text="Enquiry aayi" sub="Kal · 8:45 PM" /></Pop>
      <Pop a={at(6)}><Row icon="📞" text="Pehla call" sub="Aaj · 10:30 AM" tone={SX.red} /></Pop>
      <Pop a={at(9)} style={{ marginTop: 16 }}><span style={{ display: "inline-block", background: SX.red, color: "#fff", borderRadius: 12, padding: "8px 16px", fontSize: 26, fontWeight: 800 }}>⏱ 13h 45m baad</span></Pop>
    </Card>
  </Scene>
);

// ---------- 3: one enquiry, two companies ----------
const Split: React.FC = () => {
  const { frame } = useA();
  const two = frame >= L(2);
  return (
    <Scene from={L(1)} to={L(3)} name="enquiry">
      {!two ? (
        <Card x={190} y={720} w={640}>
          <div style={{ fontFamily: MONO, fontSize: 18, color: G }}>INDIAMART · BUY REQUIREMENT</div>
          <div style={{ fontSize: 34, fontWeight: 800, marginTop: 8 }}>Sharma Medicos, Indore</div>
          <div style={{ fontSize: 22, color: SX.dim, marginTop: 4 }}>“PCM 650 – 50 boxes, rate aur MOQ bhejiye.”</div>
          <Pop a={at(25)} style={{ marginTop: 18 }}><span style={{ background: G, color: "#031003", borderRadius: 10, padding: "6px 14px", fontWeight: 800, fontSize: 22 }}>Sent to 2 suppliers · 8:45 PM</span></Pop>
        </Card>
      ) : (
        <>
          {[["AAP", 80, at(30)], ["COMPETITOR", 530, at(32)]].map(([n, x, a]) => (
            <Pop key={n as string} a={a as number}>
              <Card x={x as number} y={760} w={410} probe={n === "AAP"}>
                <div style={{ fontFamily: MONO, fontSize: 18, letterSpacing: 2, color: n === "AAP" ? SX.dim : SX.amber }}>{n as string}</div>
                <div style={{ fontSize: 28, fontWeight: 800, marginTop: 6 }}>Sharma Medicos</div>
                <div style={{ fontSize: 18, color: SX.dim, fontFamily: MONO }}>IndiaMART · 8:45 PM</div>
              </Card>
            </Pop>
          ))}
        </>
      )}
    </Scene>
  );
};

// ---------- 4/5: same minute vs. nothing ----------
const Race: React.FC = () => {
  const { frame } = useA();
  return (
    <Scene from={L(3)} to={L(5)} name="race">
      <Card x={80} y={640} w={400} style={{ opacity: 0.85 }}>
        <div style={{ fontFamily: MONO, fontSize: 18, letterSpacing: 2, color: SX.dim }}>AAP</div>
        <Row icon="📧" text="Email · unread" sub="8:45 PM" tone={SX.dim} />
        <Row icon="📄" text="Excel mein" sub="kal dekhenge" tone={SX.dim} />
        <Row icon="😴" text="Team ghar" sub="7 PM se offline" tone={SX.dim} />
      </Card>
      <Card x={510} y={640} w={420} probe={false} style={{ border: `2px solid ${SX.amber}88` }}>
        <div style={{ fontFamily: MONO, fontSize: 18, letterSpacing: 2, color: SX.amber }}>COMPETITOR</div>
        <Pop a={at(40)}><Row icon="⚡" text="Lead CRM mein" sub="8:45 PM · IndiaMART tag" /></Pop>
        <Pop a={at(44)}><Row icon="👤" text="Rep: Rahul" sub="auto-assigned" /></Pop>
        <Pop a={at(48)}><Row icon="🔔" text="Alert bheja" sub="8:46 PM" tone={SX.amber} /></Pop>
        <Pop a={at(57)}><Row icon="📞" text="Call · 8:52 PM" sub="rate + MOQ bataya" /></Pop>
        <Pop a={at(61)}><Row icon="📎" text="Rate list.pdf" sub="WhatsApp pe" /></Pop>
      </Card>
      {frame >= at(64) ? <Stamp a={at(64)} text="ORDER · 8:58 PM" color={G} x={500} y={1240} /> : null}
    </Scene>
  );
};

// ---------- 6: excel ----------
const Sheet: React.FC = () => {
  const rows: [string, string, string, boolean][] = [["Amit K.", "6:10 PM", "Called", false], ["Neha P.", "7:32 PM", "Called", false], ["Sharma Medicos", "8:45 PM", "Not called", true], ["Sana M.", "9:31 PM", "Not called", false], ["Vikas R.", "10:18 PM", "Not called", false]];
  return (
    <Scene from={L(5)} to={L(6)} name="excel">
      <Card x={110} y={680} w={800} style={{ background: "#F2F5F1", color: "#111", border: "none" }}>
        <div style={{ display: "flex", justifyContent: "space-between", fontSize: 22, fontWeight: 800 }}><span>📄 Leads_Nov.xlsx</span><span style={{ color: "#888", fontFamily: MONO, fontSize: 16 }}>last edit: kal 6 PM</span></div>
        {rows.map(([n, tm, st, hot], k) => (
          <div key={n} style={{ display: "flex", gap: 10, marginTop: k ? 6 : 16, padding: "10px 12px", borderRadius: 8, background: hot ? "#FFF3C4" : k % 2 ? "#fff" : "#F7F8F6", border: hot ? "3px solid #E0A800" : "1px solid #E5E8E3", fontSize: 22 }}>
            <span style={{ flex: 1, fontWeight: 700 }}>{n}</span><span style={{ width: 110, fontFamily: MONO, fontSize: 18 }}>{tm}</span><span style={{ width: 130, color: st === "Called" ? "#1E9E5A" : "#C0392B", fontWeight: 700 }}>{st}</span>
          </div>
        ))}
      </Card>
      <Stamp a={at(73)} text="13h 45m" color={SX.red} x={560} y={1150} />
    </Scene>
  );
};

// ---------- 7: system bars ----------
const Bars: React.FC = () => {
  const { frame } = useA();
  const w = (a: number, to: number) => interpolate(frame, [a, a + 16], [0, to], { ...CL, easing: Easing.out(Easing.cubic) });
  return (
    <Scene from={L(6)} to={L(7)} name="system">
      <Card x={130} y={720} w={760}>
        <div style={{ fontFamily: MONO, fontSize: 18, letterSpacing: 2, color: SX.dim }}>ENQUIRY SE PEHLA CALL</div>
        <div style={{ marginTop: 20, display: "flex", justifyContent: "space-between", fontSize: 28, fontWeight: 800 }}><span>Aap · Excel</span><span style={{ color: SX.red }}>13h 45m</span></div>
        <div style={{ marginTop: 10, height: 22, borderRadius: 11, background: "#1A241D" }}><div style={{ width: `${w(L(6), 100)}%`, height: "100%", borderRadius: 11, background: SX.red }} /></div>
        <div style={{ marginTop: 26, display: "flex", justifyContent: "space-between", fontSize: 28, fontWeight: 800 }}><span>Competitor · CRM</span><span style={{ color: G }}>7 min</span></div>
        <div style={{ marginTop: 10, height: 22, borderRadius: 11, background: "#1A241D" }}><div style={{ width: `${w(at(81), 4)}%`, minWidth: 22, height: "100%", borderRadius: 11, background: G }} /></div>
      </Card>
    </Scene>
  );
};

// ---------- 8: replay with Solvix ----------
const Replay: React.FC = () => {
  const { frame, sp } = useA();
  const spin = interpolate(frame - L(7), [0, 24], [0, -360], { ...CL, easing: Easing.inOut(Easing.cubic) });
  return (
    <Scene from={L(7)} to={L(8)} name="replay">
      <div data-el="card" data-kind="content" style={{ position: "absolute", left: 130, right: 190, top: 700, height: 520, display: "flex", flexDirection: "column", alignItems: "center", justifyContent: "center", gap: 20 }}>
        <div style={{ position: "relative", width: 280, height: 280, display: "grid", placeItems: "center" }}>
          <svg width={280} height={280} style={{ position: "absolute", left: 0, top: 0 }}><circle cx={140} cy={140} r={134} fill="none" stroke={`${G}88`} strokeWidth={6} strokeDasharray="18 12" strokeDashoffset={spin * 2} /></svg>
          <Img src={staticFile(LOGO)} style={{ width: 200, height: 200, transform: `scale(${Math.min(1, sp(L(7)))})` }} />
        </div>
        <div style={{ fontFamily: MONO, fontSize: 26, letterSpacing: 4, color: G }}>⏪ REPLAY · KAL 8:45 PM</div>
      </div>
    </Scene>
  );
};

// ---------- 9-11: real CRM screens ----------
const SCR = { x: 300, y: 600, w: 420, h: 760 };
const K = (SCR.w - 24) / 430;
const RealPhone: React.FC<{ from: number; to: number; name: string; img: string; cy: number; ring: [number, number, number, number]; ringAt: number; badge: string }> = ({ from, to, name, img, cy, ring, ringAt, badge }) => {
  const { frame, sp } = useA();
  const H = SCR.h - 24;
  const top = Math.min(0, Math.max(H - 932 * K, H / 2 - cy * K));
  return (
    <Scene from={from} to={to} name={name}>
      <PhoneFrame x={SCR.x} y={SCR.y} w={SCR.w} h={SCR.h} screenBg="#F4F6F4">
        <Img src={shot(img)} style={{ position: "absolute", left: 0, top, width: SCR.w - 24 }} />
        {frame >= ringAt ? <div style={{ position: "absolute", left: ring[0] * K, top: top + ring[1] * K, width: ring[2] * K, height: ring[3] * K, borderRadius: 12, border: `4px solid ${G}`, background: `${G}1A`, boxShadow: `0 0 20px ${G}88`, opacity: interpolate(frame - ringAt, [0, 5], [0, 1], CL) }} /> : null}
      </PhoneFrame>
      {frame >= ringAt ? (
        <div data-el="sticker" data-kind="content" data-overlap-ok="card" style={{ position: "absolute", left: 640, top: 1250, background: G, color: "#031003", fontFamily: FONT, fontWeight: 800, fontSize: 28, borderRadius: 14, padding: "8px 16px", transform: `scale(${Math.min(1, sp(ringAt))}) rotate(-3deg)`, whiteSpace: "nowrap" }}>{badge}</div>
      ) : null}
      <div style={{ position: "absolute", left: 80, top: 1300, fontFamily: MONO, fontSize: 16, color: SX.dim }}>asli Solvix CRM screen · demo data</div>
    </Scene>
  );
};

// ---------- 12: no more sorry ----------
const Won: React.FC = () => (
  <Scene from={L(11)} to={L(12)} name="won">
    <Card x={150} y={740} w={720} style={{ border: `2px solid ${G}` }}>
      <div style={{ display: "flex", alignItems: "center", gap: 18 }}>
        <div style={{ width: 80, height: 80, borderRadius: "50%", background: G, color: "#031003", display: "grid", placeItems: "center", fontSize: 44, fontWeight: 800 }}>✓</div>
        <div><div style={{ fontSize: 34, fontWeight: 800 }}>Sharma Medicos</div><div style={{ fontSize: 22, color: G }}>Order confirmed · 50 boxes</div></div>
      </div>
    </Card>
  </Scene>
);

// ---------- 13: CTA ----------
const CTA: React.FC = () => {
  const { frame, sp } = useA();
  const from = L(12);
  if (frame < from - 3) return null;
  const typed = "CRM".slice(0, Math.round(interpolate(frame, [at(141), at(142) + 4], [0, 3], CL)));
  const asked = frame < at(140);
  return (
    <div data-scene="cta" style={{ position: "absolute", inset: 0, opacity: Math.min(1, sp(from - 3)) }}>
      {asked ? (
        <Card x={130} y={700} w={760}>
          <div style={{ fontSize: 24, fontWeight: 800 }}>🌙 Aaj raat · 8 PM ke baad</div>
          {["Arjun K. · 8:12 PM", "Priya M. · 8:47 PM", "Sameer N. · 9:28 PM", "Ritu D. · 10:05 PM"].map((r, k) => (
            <div key={r} style={{ display: "flex", justifyContent: "space-between", marginTop: 12, padding: "10px 14px", borderRadius: 12, background: "#121A14", fontSize: 24 }}><span>{r}</span><span style={{ color: SX.amber, fontWeight: 800, opacity: frame >= at(134) + k * 4 ? 1 : 0 }}>?</span></div>
          ))}
        </Card>
      ) : (
        <>
          <Card x={130} y={680} w={760}>
            <div style={{ fontSize: 20, color: SX.dim, fontFamily: MONO }}>Comments</div>
            <div style={{ marginTop: 12, display: "flex", alignItems: "center", gap: 12, background: "#18201A", borderRadius: 999, padding: "12px 20px", fontSize: 32, fontWeight: 800 }}>
              <span style={{ flex: 1 }}>{typed || <span style={{ color: SX.dim, fontWeight: 500 }}>Add a comment…</span>}</span><span style={{ color: G }}>Post</span>
            </div>
          </Card>
          {frame >= at(143) ? (
            <div data-el="sticker" data-kind="content" style={{ position: "absolute", left: 130, right: 190, top: 900, background: "#F2F5F1", color: "#0A0F0B", borderRadius: 22, padding: "16px 20px", display: "flex", alignItems: "center", gap: 14, fontFamily: FONT, transform: `scale(${Math.min(1, sp(at(143)))})` }}>
              <div style={{ width: 54, height: 54, borderRadius: 14, background: "#050806", display: "grid", placeItems: "center" }}><Img src={staticFile(LOGO)} style={{ width: 46, height: 46 }} /></div>
              <div style={{ flex: 1 }}><div style={{ fontSize: 22, fontWeight: 800 }}>New message · {myBrand.handle}</div><div style={{ fontSize: 18, color: "#4A564C" }}>Ye dekho, aapki leads pe Solvix CRM kaise chalega →</div></div>
            </div>
          ) : null}
          <div style={{ position: "absolute", left: 300, top: 1080, width: 420, textAlign: "center", background: G, color: "#031003", fontFamily: FONT, fontWeight: 800, fontSize: 34, borderRadius: 18, padding: "14px 0", boxShadow: `0 0 40px ${G}66` }}>Comment CRM ↓</div>
        </>
      )}
    </div>
  );
};

// ---------- sound ----------
const SFX: Cue[] = [
  { at: 2, name: "ring", vol: 0.25, len: 30 },
  { at: at(2), name: "stamp", vol: 0.55 },
  ...BEATS.slice(1).map((b) => ({ at: b.at, name: "whoosh", vol: 0.25 })),
  ...[at(11), at(6), at(9)].map((a) => ({ at: a, name: "pop", vol: 0.35 })),
  { at: at(25), name: "message", vol: 0.4 },
  ...[at(30), at(32)].map((a) => ({ at: a, name: "pop", vol: 0.35 })),
  ...[40, 44, 48, 57, 61].map((i) => ({ at: at(i), name: "ui", vol: 0.4 })),
  { at: at(48), name: "message", vol: 0.35 },
  { at: at(64), name: "success", vol: 0.45 },
  { at: at(73), name: "buzz", vol: 0.25 },
  { at: L(7), name: "whoosh", vol: 0.45, len: 40 },
  { at: L(7) + 6, name: "impact", vol: 0.35 },
  ...[at(93), at(102), at(112), at(120)].map((a) => ({ at: a, name: "tick", vol: 0.3 })),
  { at: L(11), name: "success", vol: 0.45 },
  ...[0, 1, 2, 3].map((k) => ({ at: at(134) + k * 4, name: "pop", vol: 0.25 })),
  { at: at(141), name: "typing", vol: 0.3, len: 18 },
  { at: at(143), name: "message", vol: 0.5 },
];

export const Reel: React.FC<ReelProps> = ({ debugSafeZones, probe }) => (
  <div style={{ position: "absolute", inset: 0, overflow: "hidden" }}>
    <SolvixBackdrop glowY={80} />
    <div style={{ position: "absolute", left: -200, right: -200, top: 1480, height: 900, borderRadius: "50%", background: `radial-gradient(ellipse at 50% 0%, ${G}55, ${G}10 45%, transparent 70%)` }} />
    <SoundTrack voice="reels/solvix-lead-night/vo.wav" music="music/digital-clouds.mp3" words={words} cues={SFX} duration={durationInFrames} musicVol={0.2} />
    <TopBar />
    <Head />
    <CallScene />
    <LeadCard />
    <Split />
    <Race />
    <Sheet />
    <Bars />
    <Replay />
    <RealPhone from={L(8)} to={L(9)} name="crm-lead" img="04_leads_indiamart" cy={640} ring={[330, 650, 95, 70]} ringAt={at(93)} badge="IndiaMART · turant" />
    <RealPhone from={L(9)} to={L(10)} name="crm-reply" img="23_inbox_chat" cy={640} ring={[100, 580, 320, 180]} ringAt={at(111)} badge="Auto reply · Hindi" />
    <RealPhone from={L(10)} to={L(11)} name="crm-followups" img="05_dashboard_followups" cy={700} ring={[120, 600, 130, 270]} ringAt={at(120)} badge="Follow-ups · aaj" />
    <Won />
    <CTA />
    <CaptionPill />
    {debugSafeZones ? <SafeZones /> : null}
    {probe ? <LayoutProbe /> : null}
  </div>
);
