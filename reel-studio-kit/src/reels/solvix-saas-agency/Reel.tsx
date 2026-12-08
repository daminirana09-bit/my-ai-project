// Reel "solvix-saas-agency" (~40 s, 1080x1920): "Agency chalate ho? Posts mat becho, software becho" for Solvix Web's
// white-label software for agencies (the user confirmed Solvix offers it). Style inspired by a reference reel; own
// script and voice (no reference audio, no other brand). Visuals in the Solvix logo colours, keyed to word indices,
// so the voice drops in with: npm run voice:timed -- solvix-saas-agency --voice JBFqnCBsd6RMkjVDRZzb
// Only confirmed claims: white-label (your logo, your name), client dashboard features as listed by the user's offer.
import React from "react";
import { interpolate } from "remotion";
import { brand as myBrand } from "../../brand";
import { type ReelProps } from "../../components";
import { LayoutProbe } from "../../components/probe";
import { SafeZones } from "../../components/SafeZones";
import { CL, CommentCTA, CornerBrand, FONT, MONO, SolvixBackdrop, SoundTrack, SX, useA, type Cue } from "../../components/solvix";
import { timing } from "../../timing";
import words from "../../../public/reels/solvix-saas-agency/captions.words.json";

const W = words as { word: string; start: number; end: number }[];
const T = (i: number) => W[i].start; // seconds at which word i is spoken
const f = (s: number) => Math.round(s * 30);
export const durationInFrames = timing(words).duration(1.0);
const G = SX.green;
const EMO = "'Noto Color Emoji', sans-serif";

// ---------- headline per beat ----------
const HEADS: { at: number; a: string; b?: string; tone?: "red" | "green" }[] = [
  { at: 0, a: "Agency chalate ho?" },
  { at: T(5), a: "Sirf posts", b: "mat becho.", tone: "red" },
  { at: T(10), a: "Apna software", b: "becho.", tone: "green" },
  { at: T(13), a: "Posts bechoge…" },
  { at: T(24), a: "Software bechoge…" },
  { at: T(32), a: "Fark samjho…" },
  { at: T(34), a: "Posts ka rate:", b: "har mahine negotiate.", tone: "red" },
  { at: T(42), a: "Software ka plan:", b: "har mahine chalu.", tone: "green" },
  { at: T(50), a: "Code likhne ki", b: "zaroorat nahi.", tone: "green" },
  { at: T(57), a: "Solvix Web", b: "White-label software", tone: "green" },
  { at: T(62), a: "Aapka logo,", b: "aapka naam.", tone: "green" },
  { at: T(66), a: "Client ko dikhega", b: "aapka dashboard.", tone: "green" },
  { at: T(78), a: "Ab aap…" },
  { at: T(88), a: "Details chahiye?" },
];
const Headline: React.FC = () => {
  const { frame } = useA();
  let k = 0;
  HEADS.forEach((h, i) => { if (frame >= f(h.at)) k = i; });
  const h = HEADS[k];
  const p = h.at === 0 ? 1 : interpolate(frame - f(h.at), [0, 7], [0, 1], CL);
  const col = h.tone === "red" ? SX.red : G;
  return (
    <div data-el="title" data-kind="content" style={{ position: "absolute", left: 70, right: 130, top: 330, textAlign: "center", fontFamily: FONT, fontWeight: 800, letterSpacing: -1.5 }}>
      <div style={{ fontSize: 72, color: SX.ink, opacity: p, transform: `translateY(${(1 - p) * 14}px)` }}>{h.a}</div>
      {h.b ? (
        <div style={{ display: "inline-block", position: "relative", marginTop: 6, opacity: p, transform: `translateY(${(1 - p) * 18}px)` }}>
          <div style={{ position: "absolute", left: 0, right: 0, bottom: 8, height: 22, borderRadius: 6, background: `${col}55`, transformOrigin: "left", transform: `scaleX(${interpolate(frame - f(h.at), [4, 14], [0, 1], CL)})` }} />
          <div style={{ position: "relative", fontSize: h.b.length > 16 ? 58 : 72, color: col, padding: "0 10px", whiteSpace: "nowrap" }}>{h.b}</div>
        </div>
      ) : null}
    </div>
  );
};

// ---------- small building blocks ----------
const Pop: React.FC<{ at: number; x: number; y: number; children: React.ReactNode; rot?: number; until?: number }> = ({ at, x, y, children, rot = 0, until }) => {
  const { frame, sp } = useA();
  if (frame < f(at) || (until !== undefined && frame >= f(until))) return null;
  const s = Math.min(1, sp(f(at), { damping: 10, stiffness: 220, mass: 0.6 }));
  return <div style={{ position: "absolute", left: x, top: y, transform: `scale(${s}) rotate(${rot}deg)`, transformOrigin: "center" }}>{children}</div>;
};
const Emoji: React.FC<{ e: string; size?: number }> = ({ e, size = 150 }) => <div style={{ fontFamily: EMO, fontSize: size, lineHeight: 1, filter: "drop-shadow(0 16px 24px rgba(0,0,0,.5))" }}>{e}</div>;
const Tag: React.FC<{ text: string; tone?: string }> = ({ text, tone = SX.amber }) => (
  <div style={{ background: tone, color: "#140E02", fontFamily: FONT, fontWeight: 800, fontSize: 38, borderRadius: 14, padding: "8px 20px 8px 34px", position: "relative", boxShadow: "0 14px 30px rgba(0,0,0,.45)", whiteSpace: "nowrap" }}>
    <span style={{ position: "absolute", left: 12, top: "50%", width: 12, height: 12, marginTop: -6, borderRadius: "50%", background: "#140E02" }} />{text}
  </div>
);
const Bubble: React.FC<{ text: string; tone?: string }> = ({ text, tone = SX.ink }) => (
  <div style={{ background: tone, color: tone === SX.ink ? "#0A0F0B" : "#031003", fontFamily: FONT, fontWeight: 800, fontSize: 34, borderRadius: 20, padding: "12px 24px", boxShadow: "0 14px 30px rgba(0,0,0,.45)", whiteSpace: "nowrap" }}>{text}</div>
);
const Post: React.FC<{ hue: number; w?: number }> = ({ hue, w = 230 }) => (
  <div style={{ width: w, borderRadius: 18, background: "#F2F5F1", padding: 12, boxShadow: "0 20px 40px rgba(0,0,0,.5)" }}>
    <div style={{ display: "flex", gap: 8, alignItems: "center" }}><div style={{ width: 22, height: 22, borderRadius: "50%", background: `hsl(${hue},80%,55%)` }} /><div style={{ height: 8, width: 90, borderRadius: 4, background: "#D5DAD3" }} /></div>
    <div style={{ marginTop: 10, height: w * 0.8, borderRadius: 12, background: `linear-gradient(160deg, hsl(${hue},85%,62%), hsl(${hue + 40},80%,45%))`, position: "relative" }}>
      <div style={{ position: "absolute", left: "58%", top: "18%", width: 34, height: 34, borderRadius: "50%", background: "#fff9" }} />
      <div style={{ position: "absolute", left: 0, right: 0, bottom: 0, height: "45%", background: `linear-gradient(150deg, transparent 40%, hsl(${hue + 60},70%,35%) 41%)`, borderRadius: "0 0 12px 12px" }} />
    </div>
    <div style={{ marginTop: 8, display: "flex", gap: 8, fontSize: 18 }}><span style={{ fontFamily: EMO }}>♡</span><span style={{ color: "#888", fontFamily: MONO, fontSize: 14 }}>48 likes</span></div>
  </div>
);
const Dash: React.FC<{ title: string; url: string; grow?: number; w?: number }> = ({ title, url, grow = 1, w = 640 }) => (
  <div style={{ width: w, borderRadius: 22, background: "#0E1510", border: `2px solid ${SX.line}`, boxShadow: `0 30px 70px rgba(0,0,0,.6), 0 0 60px ${G}22`, overflow: "hidden", fontFamily: FONT, color: SX.ink }}>
    <div style={{ display: "flex", alignItems: "center", gap: 8, padding: "10px 14px", background: "#141C16", borderBottom: `1px solid ${SX.line}` }}>
      {["#FF5F57", "#FEBC2E", "#28C840"].map((c) => <span key={c} style={{ width: 11, height: 11, borderRadius: "50%", background: c }} />)}
      <span style={{ marginLeft: 10, fontFamily: MONO, fontSize: 15, color: SX.dim }}>🔒 {url}</span>
    </div>
    <div style={{ display: "flex" }}>
      <div style={{ width: 70, padding: "14px 0", display: "flex", flexDirection: "column", alignItems: "center", gap: 12, borderRight: `1px solid ${SX.line}` }}>
        <div style={{ width: 34, height: 34, borderRadius: 10, background: G, color: "#031003", display: "grid", placeItems: "center", fontWeight: 800 }}>{title[0]}</div>
        {[SX.red, "#4C7DFF", SX.amber, G].map((c) => <div key={c} style={{ width: 22, height: 22, borderRadius: 6, background: `${c}55` }} />)}
      </div>
      <div style={{ flex: 1, padding: 16 }}>
        <div style={{ fontSize: 20, fontWeight: 800 }}>{title}</div>
        <div style={{ display: "flex", gap: 10, marginTop: 12 }}>
          {[["Posts", "128"], ["Reviews", "4.9★"], ["Leads", String(Math.round(300 + 42 * grow))]].map(([k, v]) => (
            <div key={k} style={{ flex: 1, background: "#141C16", borderRadius: 10, padding: "8px 10px" }}><div style={{ fontSize: 13, color: SX.dim, fontFamily: MONO }}>{k}</div><div style={{ fontSize: 22, fontWeight: 800 }}>{v}</div></div>
          ))}
        </div>
        <div style={{ display: "flex", alignItems: "flex-end", gap: 10, height: 120, marginTop: 14 }}>
          {[40, 55, 48, 70, 62, 85, 100].map((h, i) => <div key={i} style={{ flex: 1, height: `${h * (0.5 + 0.5 * grow)}%`, borderRadius: 6, background: i === 6 ? SX.amber : G }} />)}
        </div>
      </div>
    </div>
  </div>
);
const Chip: React.FC<{ icon: string; text: string; tone?: string }> = ({ icon, text, tone = SX.card }) => (
  <div style={{ display: "flex", alignItems: "center", gap: 10, background: tone, border: `2px solid ${SX.line}`, borderRadius: 16, padding: "12px 18px", fontFamily: FONT, fontWeight: 800, fontSize: 30, color: tone === SX.card ? SX.ink : "#031003", whiteSpace: "nowrap", boxShadow: "0 12px 26px rgba(0,0,0,.45)" }}>
    <span style={{ fontFamily: EMO }}>{icon}</span>{text}
  </div>
);

// ---------- scenes ----------
const Scene: React.FC<{ from: number; to: number; name: string; children: React.ReactNode }> = ({ from, to, name, children }) => {
  const { frame } = useA();
  if (frame < f(from) || frame >= f(to)) return null;
  const o = from === 0 ? interpolate(frame, [f(to) - 4, f(to)], [1, 0], CL) : interpolate(frame, [f(from), f(from) + 4, f(to) - 4, f(to)], [0, 1, 1, 0], CL);
  return (
    <div data-scene={name} style={{ position: "absolute", inset: 0, opacity: o }}>
      <div data-el="card" data-kind="content" style={{ position: "absolute", left: 80, right: 140, top: 620, height: 820 }} />
      {children}
    </div>
  );
};

const Posts1: React.FC = () => {
  const { frame } = useA();
  const strike = interpolate(frame, [f(T(8)), f(T(8) + 0.36)], [0, 1], CL);
  return (
    <Scene from={0} to={T(10)} name="posts">
      <Pop at={0} x={380} y={800} until={T(5)}><Emoji e="🧑‍💼" size={240} /></Pop>
      <Pop at={T(5)} x={130} y={760} rot={-8}><Post hue={200} /></Pop>
      <Pop at={T(5) + 0.25} x={390} y={700} rot={2}><Post hue={340} /></Pop>
      <Pop at={T(6)} x={640} y={770} rot={8}><Post hue={30} /></Pop>
      <Pop at={T(6) + 0.2} x={170} y={700} rot={-10}><Tag text="₹500" /></Pop>
      <Pop at={T(7)} x={680} y={710} rot={8}><Tag text="₹700" /></Pop>
      <Pop at={T(7) + 0.2} x={430} y={1110}><Tag text="₹999" /></Pop>
      {strike > 0 ? <div style={{ position: "absolute", left: 120, top: 980, width: 760 * strike, height: 14, borderRadius: 7, background: SX.red, transform: "rotate(-12deg)", transformOrigin: "left", boxShadow: `0 0 24px ${SX.red}` }} /> : null}
    </Scene>
  );
};
const StopSell: React.FC = () => (
  <Scene from={T(10)} to={T(13)} name="own-software">
    <Pop at={T(10) + 0.1} x={190} y={760}><Dash title="Your Agency" url="app.youragency.com" /></Pop>
    <Pop at={T(11)} x={560} y={1180}><Bubble text="✨ Aapka apna software" tone={G} /></Pop>
  </Scene>
);
const PostsSell: React.FC = () => (
  <Scene from={T(13)} to={T(24)} name="posts-sell">
    <Pop at={T(13) + 0.15} x={300} y={700} rot={-6}><Post hue={340} w={300} /></Pop>
    <Pop at={T(15)} x={640} y={720} rot={10}><Tag text="₹2,000" /></Pop>
    <Pop at={T(17)} x={400} y={1060}><Emoji e="😒" size={170} /></Pop>
    <Pop at={T(17) + 0.2} x={620} y={1100}><Bubble text="Itna kyun?" /></Pop>
    <Pop at={T(19)} x={180} y={1250}><Bubble text="Canva se ho jaata hai…" tone={SX.amber} /></Pop>
  </Scene>
);
const SoftSell: React.FC = () => {
  const { frame } = useA();
  return (
    <Scene from={T(24)} to={T(32)} name="software-sell">
      <Pop at={T(24) + 0.15} x={190} y={680}><Dash title="Your Agency" url="app.youragency.com" grow={interpolate(frame, [f(T(24) + 0.15), f(T(28))], [0.2, 1], CL)} /></Pop>
      <Pop at={T(28) - 0.2} x={420} y={1080}><Emoji e="😮" size={170} /></Pop>
      <Pop at={T(28)} x={250} y={1270}><Bubble text="Wow, ye aapne banaya?" tone={G} /></Pop>
    </Scene>
  );
};
const Versus: React.FC = () => (
  <Scene from={T(32)} to={T(34)} name="versus">
    <Pop at={T(32)} x={420} y={820} until={T(32) + 0.01}><Emoji e="🤔" size={220} /></Pop>
    <Pop at={T(32) + 0.1} x={170} y={820} rot={-6}>
      <div style={{ width: 280, height: 300, borderRadius: 28, background: "#F2F5F1", display: "flex", flexDirection: "column", alignItems: "center", justifyContent: "center", gap: 10, fontFamily: FONT, color: "#111", boxShadow: "0 24px 50px rgba(0,0,0,.5)" }}>
        <Emoji e="🖼️" size={90} /><div style={{ fontSize: 42, fontWeight: 800 }}>Canva</div><div style={{ fontSize: 22, color: "#666" }}>Posts</div>
      </div>
    </Pop>
    <Pop at={T(32) + 0.35} x={440} y={930}><div style={{ width: 120, height: 120, borderRadius: "50%", background: SX.amber, color: "#140E02", display: "grid", placeItems: "center", fontFamily: FONT, fontWeight: 800, fontSize: 52, boxShadow: "0 14px 30px rgba(0,0,0,.5)" }}>VS</div></Pop>
    <Pop at={T(33)} x={590} y={820} rot={6}>
      <div style={{ width: 280, height: 300, borderRadius: 28, background: "#0E1510", border: `3px solid ${G}`, display: "flex", flexDirection: "column", alignItems: "center", justifyContent: "center", gap: 10, fontFamily: FONT, color: SX.ink, boxShadow: `0 24px 50px rgba(0,0,0,.5), 0 0 50px ${G}44` }}>
        <Emoji e="🚀" size={90} /><div style={{ fontSize: 42, fontWeight: 800, color: G }}>SaaS</div><div style={{ fontSize: 22, color: SX.dim }}>Software</div>
      </div>
    </Pop>
  </Scene>
);
const Negotiate: React.FC = () => {
  const { frame } = useA();
  const price = frame >= f(T(39)) ? "₹2,500" : frame >= f(T(37)) ? "₹4,700" : "₹5,000";
  return (
    <Scene from={T(34)} to={T(42)} name="negotiate">
      <Pop at={T(34) + 0.15} x={170} y={760}>
        <div style={{ width: 200, borderRadius: 24, overflow: "hidden", background: "#F2F5F1", textAlign: "center", fontFamily: FONT, boxShadow: "0 20px 40px rgba(0,0,0,.5)" }}>
          <div style={{ height: 44, background: SX.red }} />
          <div style={{ fontSize: 100, fontWeight: 800, color: "#111", lineHeight: 1.1 }}>30</div><div style={{ fontSize: 24, color: "#666", paddingBottom: 12 }}>din</div>
        </div>
      </Pop>
      <Pop at={T(36)} x={470} y={820} rot={-6}><Tag text={price} tone={SX.red} /></Pop>
      <Pop at={T(37)} x={540} y={720}><Bubble text="Thoda kam karo?" /></Pop>
      <Pop at={T(39)} x={600} y={960}><Bubble text="Discount?" /></Pop>
    </Scene>
  );
};
const Renew: React.FC = () => {
  const { frame } = useA();
  const spin = (frame - f(T(42))) * 8;
  return (
    <Scene from={T(42)} to={T(50)} name="monthly">
      <Pop at={T(42) + 0.15} x={170} y={820}><div style={{ fontFamily: EMO, fontSize: 150, transform: `rotate(${spin}deg)` }}>🔄</div></Pop>
      <Pop at={T(44)} x={380} y={800}>
        <div style={{ width: 460, borderRadius: 22, background: "#0E1510", border: `2px solid ${SX.line}`, padding: "20px 24px", fontFamily: FONT, color: SX.ink, boxShadow: "0 20px 40px rgba(0,0,0,.5)" }}>
          <div style={{ fontSize: 26, fontWeight: 800 }}>Your Agency · Software plan</div>
          <div style={{ fontSize: 18, color: SX.dim, fontFamily: MONO, marginTop: 4 }}>Client: Sharma Clinic · monthly</div>
          <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between", marginTop: 16, fontSize: 24, fontWeight: 700 }}>
            Monthly · active
            <div style={{ width: 70, height: 38, borderRadius: 19, background: G, position: "relative" }}><div style={{ position: "absolute", right: 4, top: 4, width: 30, height: 30, borderRadius: "50%", background: "#fff" }} /></div>
          </div>
        </div>
      </Pop>
      <Pop at={T(46)} x={700} y={760} rot={10}><Bubble text="PAID ✓" tone={G} /></Pop>
    </Scene>
  );
};
const NoCode: React.FC = () => {
  const { frame } = useA();
  const x = interpolate(frame, [f(T(55)), f(T(55) + 0.4)], [0, 1], CL);
  return (
    <Scene from={T(50)} to={T(57)} name="no-code">
      <Pop at={T(50) + 0.2} x={210} y={780}>
        <div style={{ width: 600, borderRadius: 20, background: "#0B0F0C", border: `2px solid ${SX.line}`, padding: 22, boxShadow: "0 20px 40px rgba(0,0,0,.5)" }}>
          {[["#C678DD", 60], ["#61AFEF", 80], ["#98C379", 50], ["#E5C07B", 70], ["#61AFEF", 40], ["#E06C75", 65]].map(([c, w], i) => <div key={i} style={{ height: 14, width: `${w}%`, borderRadius: 7, background: c as string, marginTop: i ? 14 : 0, marginLeft: (i % 3) * 30 }} />)}
        </div>
      </Pop>
      {x > 0 ? <div style={{ position: "absolute", left: 420, top: 780, fontFamily: FONT, fontWeight: 800, fontSize: 260, color: SX.red, opacity: x, transform: `scale(${0.6 + 0.4 * x})`, textShadow: `0 0 40px ${SX.red}` }}>✕</div> : null}
    </Scene>
  );
};
const WhiteLabel: React.FC = () => {
  const { frame } = useA();
  const mine = frame >= f(T(62));
  return (
    <Scene from={T(57)} to={T(66)} name="white-label">
      <Pop at={T(57) + 0.2} x={190} y={760}>
        <div style={{ width: 640, borderRadius: 24, background: "#0E1510", border: `2px solid ${mine ? G : SX.line}`, padding: "26px 28px", fontFamily: FONT, color: SX.ink, boxShadow: `0 24px 60px rgba(0,0,0,.6), 0 0 60px ${G}22` }}>
          <div style={{ fontFamily: MONO, fontSize: 18, color: SX.dim }}>🔒 {mine ? "app.youragency.com" : "Solvix Web · white-label"}</div>
          <div style={{ display: "flex", alignItems: "center", gap: 16, marginTop: 18 }}>
            <div style={{ width: 80, height: 80, borderRadius: 20, background: mine ? G : "#2A332C", color: mine ? "#031003" : SX.dim, display: "grid", placeItems: "center", fontSize: 40, fontWeight: 800 }}>{mine ? "YA" : "S"}</div>
            <div style={{ fontSize: 44, fontWeight: 800 }}>{mine ? "Your Agency" : "Solvix Web"}</div>
          </div>
          <div style={{ display: "flex", gap: 14, marginTop: 22 }}>{["🖼️", "📍", "⭐", "📊"].map((e) => <div key={e} style={{ flex: 1, height: 80, borderRadius: 16, background: "#141C16", display: "grid", placeItems: "center", fontFamily: EMO, fontSize: 40 }}>{e}</div>)}</div>
        </div>
      </Pop>
      <Pop at={T(63)} x={250} y={1180}><Bubble text="✓ Aapka logo" tone={G} /></Pop>
      <Pop at={T(65)} x={560} y={1180}><Bubble text="✓ Aapka naam" tone={G} /></Pop>
    </Scene>
  );
};
const Client: React.FC = () => (
  <Scene from={T(66)} to={T(78)} name="client-dashboard">
    <Pop at={T(66) + 0.15} x={190} y={660}><Dash title="Your Agency" url="app.youragency.com" /></Pop>
    <Pop at={T(71)} x={120} y={1130}><Chip icon="📸" text="Social posting" /></Pop>
    <Pop at={T(73)} x={500} y={1130}><Chip icon="📍" text="Google profile" /></Pop>
    <Pop at={T(75)} x={160} y={1240}><Chip icon="⭐" text="Reviews" /></Pop>
    <Pop at={T(77)} x={470} y={1240}><Chip icon="📊" text="Reports" /></Pop>
  </Scene>
);
const NowYou: React.FC = () => {
  const { frame } = useA();
  const cut = interpolate(frame, [f(T(83)), f(T(83) + 0.4)], [0, 1], CL);
  return (
    <Scene from={T(78)} to={T(88)} name="now-you">
      <Pop at={T(81)} x={290} y={720}>
        <div style={{ position: "relative", background: "#1A221C", color: SX.dim, fontFamily: FONT, fontWeight: 800, fontSize: 48, borderRadius: 16, padding: "12px 30px", transform: "rotate(-3deg)" }}>
          Service Agency
          <div style={{ position: "absolute", left: 20, top: "50%", height: 6, width: `calc((100% - 40px) * ${cut})`, background: SX.red }} />
        </div>
      </Pop>
      <Pop at={T(85)} x={170} y={900}><div style={{ background: G, color: "#031003", fontFamily: FONT, fontWeight: 800, fontSize: 66, borderRadius: 22, padding: "12px 34px", boxShadow: `0 0 60px ${G}88`, whiteSpace: "nowrap" }}>Software Company</div></Pop>
      <Pop at={T(86)} x={440} y={1090}><Emoji e="🚀" size={170} /></Pop>
    </Scene>
  );
};
const SFX: Cue[] = [
  ...HEADS.slice(1).map((h) => ({ at: f(h.at) - 2, name: "whoosh", vol: 0.22 })),
  ...[T(6), T(7), T(7) + 0.2].map((s) => ({ at: f(s), name: "pop", vol: 0.3 })),
  { at: f(T(8)), name: "stamp", vol: 0.4 },
  { at: f(T(17)), name: "buzz", vol: 0.2 },
  { at: f(T(28)), name: "success", vol: 0.35 },
  ...[T(37), T(39)].map((s) => ({ at: f(s), name: "pop", vol: 0.3 })),
  { at: f(T(46)), name: "success", vol: 0.3 },
  { at: f(T(55)), name: "buzz", vol: 0.25 },
  ...[T(63), T(65), T(71), T(73), T(75), T(77)].map((s) => ({ at: f(s), name: "pop", vol: 0.3 })),
  { at: f(T(83)), name: "stamp", vol: 0.4 },
  { at: f(T(85)), name: "success", vol: 0.4 },
  { at: f(T(88)) + 14, name: "typing", vol: 0.3, len: 20 },
  { at: f(T(88)) + 40, name: "message", vol: 0.45 },
];

export const Reel: React.FC<ReelProps> = ({ debugSafeZones, probe }) => (
  <div style={{ position: "absolute", inset: 0, overflow: "hidden" }}>
    <SolvixBackdrop glowY={60} />
    <SoundTrack voice="reels/solvix-saas-agency/vo.wav" music="music/hiphop-02.mp3" words={W} cues={SFX} duration={durationInFrames} musicVol={0.2} />
    <CornerBrand handle={myBrand.handle} />
    <Headline />
    <Posts1 />
    <StopSell />
    <PostsSell />
    <SoftSell />
    <Versus />
    <Negotiate />
    <Renew />
    <NoCode />
    <WhiteLabel />
    <Client />
    <NowYou />
    <CommentCTA at={f(T(88))} keyword="SAAS" question="White-label software?" handle={myBrand.handle} sub="Details DM mein" />
    {debugSafeZones ? <SafeZones /> : null}
    {probe ? <LayoutProbe /> : null}
  </div>
);

