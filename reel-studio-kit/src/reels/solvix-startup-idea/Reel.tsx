// Reel "solvix-startup-idea" (~41 s, 1080x1920 portrait): "Startup idea" explainer — online token + live queue
// for clinics, salons and service centres. Style: serif line + bold highlighted keyword on the left/top, line icons
// that animate on the spoken words; in the Solvix logo colours (black + neon green).
// Voice: Piper "hi_IN-rohan-medium" (free, offline). Music + SFX: Mixkit free licences.
import React from "react";
import { Easing, Img, interpolate, staticFile } from "remotion";
import { brand as myBrand } from "../../brand";
import { type ReelProps } from "../../components";
import { LayoutProbe } from "../../components/probe";
import { SafeZones } from "../../components/SafeZones";
import { Captions, CL, FONT, LOGO, MONO, SolvixBackdrop, SoundTrack, SX, useA, type Cue } from "../../components/solvix";
import { timing } from "../../timing";
import words from "../../../public/reels/solvix-startup-idea/captions.words.json";

export const t = timing(words);
const at = (i: number) => t.at(i, 0);
export const durationInFrames = t.duration(1.0);
const SERIF = "'Instrument Serif', serif";
const INK = SX.ink;
const G = SX.green;

// ---------- headline (serif line + bold keyword) ----------
const HEADS: { at: number; a: string; b: string; tone?: "red" }[] = [
  { at: 0, a: "Chalo, aaj ek", b: "STARTUP IDEA" },
  { at: at(7), a: "Clinic ya salon mein", b: "APPOINTMENT" },
  { at: at(16), a: "ghanton", b: "WAIT?", tone: "red" },
  { at: at(20), a: "Socho, agar", b: "ghar baithe hi" },
  { at: at(24), a: "Apna token", b: "BOOK karo" },
  { at: at(28), a: "Phone pe dekho", b: "LIVE QUEUE" },
  { at: at(33), a: "Tumhara number", b: "kab aayega?" },
  { at: at(37), a: "Ek simple", b: "PLATFORM" },
  { at: at(43), a: "Clinics · Salons", b: "Service Centres" },
  { at: at(49), a: "Customers se", b: "CONNECT" },
  { at: at(52), a: "Business dein", b: "monthly subscription" },
  { at: at(59), a: "Customers ka", b: "time bache!" },
  { at: at(65), a: "Simple si", b: "problem" },
  { at: at(70), a: "Roz kitne logon ka", b: "TIME bachega?" },
  { at: at(78), a: "Ab batao…", b: "" },
  { at: at(80), a: "Kya tum idea ko", b: "BUSINESS banaoge?" },
  { at: at(87), a: "Comment karo", b: "IDEA" },
];
const Headline: React.FC = () => {
  const { frame } = useA();
  let k = 0;
  HEADS.forEach((h, i) => { if (frame >= h.at) k = i; });
  const h = HEADS[k];
  const p = interpolate(frame - h.at, [0, 8], [0, 1], { ...CL, easing: Easing.out(Easing.cubic) });
  const bar = interpolate(frame - h.at, [4, 14], [0, 1], { ...CL, easing: Easing.out(Easing.cubic) });
  const red = h.tone === "red";
  return (
    <div data-el="title" data-kind="content" style={{ position: "absolute", left: 80, right: 140, top: 330, height: 230 }}>
      <div style={{ fontFamily: SERIF, fontSize: 84, color: INK, lineHeight: 1.05, opacity: p, transform: `translateY(${(1 - p) * 16}px)`, whiteSpace: "nowrap" }}>{h.a}</div>
      {h.b ? (
        <div style={{ position: "relative", display: "inline-block", marginTop: 8, opacity: p, transform: `translateY(${(1 - p) * 22}px)` }}>
          <div style={{ position: "absolute", left: 0, right: 0, bottom: 6, height: red ? "100%" : 30, borderRadius: 8, background: red ? SX.red : G, transformOrigin: "left", transform: `scaleX(${bar})`, opacity: red ? 1 : 0.9 }} />
          <div style={{ position: "relative", fontFamily: FONT, fontWeight: 800, fontSize: h.b.length > 16 ? 70 : 90, letterSpacing: -2, color: red ? "#fff" : INK, whiteSpace: "nowrap", padding: "0 10px" }}>{h.b}</div>
        </div>
      ) : null}
    </div>
  );
};

// ---------- line icons ----------
const S = { fill: "none", stroke: INK, strokeWidth: 3.2, strokeLinecap: "round" as const, strokeLinejoin: "round" as const };
const Icon: React.FC<{ x: number; y: number; size: number; a: number; children: React.ReactNode; vb?: string; glow?: boolean }> = ({ x, y, size, a, children, vb = "0 0 64 64", glow }) => {
  const { frame, sp } = useA();
  if (frame < a) return null;
  const s = Math.min(1, sp(a, { damping: 10, stiffness: 220, mass: 0.6 }));
  return (
    <svg width={size} height={size} viewBox={vb} style={{ position: "absolute", left: x - size / 2, top: y - size / 2, transform: `scale(${s})`, overflow: "visible", filter: glow ? `drop-shadow(0 0 18px ${G})` : "none" }}>
      {children}
    </svg>
  );
};
const Box: React.FC<{ children: React.ReactNode }> = ({ children }) => (
  <>
    <rect x="6" y="6" width="52" height="52" rx="8" {...S} />
    {children}
  </>
);
const ClinicI = () => <Box><path d="M14 52V26l18-12 18 12v26M27 52V40h10v12" {...S} /><path d="M32 22v10M27 27h10" {...S} stroke={G} /></Box>;
const SalonI = () => <Box><circle cx="22" cy="44" r="6" {...S} /><circle cx="42" cy="44" r="6" {...S} /><path d="M26 40 44 14M38 40 20 14" {...S} /></Box>;
const GearI = () => <Box><circle cx="32" cy="32" r="8" {...S} /><path d="M32 14v6M32 44v6M14 32h6M44 32h6M19 19l4 4M41 41l4 4M45 19l-4 4M23 41l-4 4" {...S} /></Box>;
const HouseI = () => <><path d="M8 30 32 10l24 20M14 26v30h36V26" {...S} /><rect x="27" y="40" width="10" height="16" {...S} /><rect x="18" y="32" width="8" height="8" {...S} stroke={G} /><rect x="38" y="32" width="8" height="8" {...S} stroke={G} /></>;
const Person: React.FC<{ x: number; y: number; c: string; a: number; size?: number }> = ({ x, y, c, a, size = 54 }) => (
  <Icon x={x} y={y} size={size} a={a}><circle cx="32" cy="20" r="10" fill={c} /><path d="M14 56c0-12 8-20 18-20s18 8 18 20z" fill={c} /></Icon>
);

// ---------- scenes ----------
const Scene: React.FC<{ from: number; to: number; name: string; children: React.ReactNode }> = ({ from, to, name, children }) => {
  const { frame } = useA();
  if (frame < from || frame >= to) return null;
  const o = interpolate(frame, [from, from + 5, to - 5, to], [0, 1, 1, 0], CL);
  return (
    <div data-scene={name} style={{ position: "absolute", inset: 0, opacity: o }}>
      <div data-el="card" data-kind="content" style={{ position: "absolute", left: 80, right: 140, top: 640, height: 760 }} />
      {children}
    </div>
  );
};
const CX = 510; // centre of the safe area

const BulbScene: React.FC = () => {
  const { frame } = useA();
  const on = interpolate(frame - at(3), [0, 8], [0, 1], CL);
  return (
    <>
      {on > 0 ? <div style={{ position: "absolute", left: CX - 260, top: 760, width: 520, height: 520, borderRadius: "50%", background: `radial-gradient(circle, ${G}55, transparent 65%)`, opacity: on }} /> : null}
      <svg width={360} height={480} viewBox="0 0 120 160" style={{ position: "absolute", left: CX - 180, top: 780, overflow: "visible" }}>
        <path d="M60 10c-26 0-44 20-44 42 0 16 9 26 17 34 5 5 7 10 7 16v6h40v-6c0-6 2-11 7-16 8-8 17-18 17-34 0-22-18-42-44-42z" fill={on > 0 ? `rgba(34,224,28,${0.25 * on})` : "none"} stroke={INK} strokeWidth="3.5" />
        <path d="M44 120h32M46 130h28M52 140h16" stroke={INK} strokeWidth="3.5" strokeLinecap="round" />
        <path d="M46 92 52 60l8 14 8-14 6 32" fill="none" stroke={on > 0.5 ? G : INK} strokeWidth="3.5" strokeLinejoin="round" />
        {on > 0 ? [0, 1, 2, 3, 4, 5, 6].map((k) => { const ang = (-90 + (k - 3) * 30) * Math.PI / 180; return <line key={k} x1={60 + Math.cos(ang) * 62} y1={52 + Math.sin(ang) * 62} x2={60 + Math.cos(ang) * (62 + 14 * on)} y2={52 + Math.sin(ang) * (62 + 14 * on)} stroke={G} strokeWidth="4" strokeLinecap="round" />; }) : null}
      </svg>
    </>
  );
};

const WaitScene: React.FC = () => {
  const { frame } = useA();
  const cols = [SX.amber, "#4C7DFF", SX.red, SX.amber, "#4C7DFF", SX.red, SX.amber];
  return (
    <>
      <Icon x={CX - 140} y={760} size={190} a={at(8)}><ClinicI /></Icon>
      <Icon x={CX + 140} y={760} size={190} a={at(10)}><SalonI /></Icon>
      {cols.map((c, k) => <Person key={k} x={CX - 270 + k * 90} y={1000} c={c} a={at(12) + k * 3} size={70} />)}
      {frame >= at(16) ? (
        <>
          <svg width={200} height={200} viewBox="0 0 64 64" style={{ position: "absolute", left: CX - 100, top: 1090 }}>
            <circle cx="32" cy="32" r="26" {...S} />
            <line x1="32" y1="32" x2={32 + 18 * Math.cos(frame / 3)} y2={32 + 18 * Math.sin(frame / 3)} {...S} stroke={SX.red} />
            <line x1="32" y1="32" x2={32 + 12 * Math.cos(frame / 30)} y2={32 + 12 * Math.sin(frame / 30)} {...S} />
          </svg>
          <div style={{ position: "absolute", left: CX + 110, top: 1060, fontFamily: FONT, fontWeight: 800, fontSize: 52, color: SX.red, transform: `translateY(${Math.sin(frame / 6) * 8}px)` }}>Zzz</div>
        </>
      ) : null}
    </>
  );
};

const HomeScene: React.FC = () => <Icon x={CX} y={1000} size={380} a={at(21)}><HouseI /></Icon>;

const QueueScene: React.FC = () => {
  const { frame, sp } = useA();
  const booked = frame >= at(26) + 4;
  const live = frame >= at(28);
  const serving = frame >= at(34) ? 11 : frame >= at(31) ? 10 : 9;
  const s = Math.min(1, sp(at(24), { damping: 14, stiffness: 160, mass: 0.7 }));
  const tap = frame >= at(26) && frame < at(26) + 16 ? interpolate(frame - at(26), [0, 16], [0, 1], CL) : 0;
  return (
    <>
      <Icon x={CX - 300} y={820} size={130} a={at(24)}><HouseI /></Icon>
      <div style={{ position: "absolute", left: CX - 190, top: 660, width: 380, height: 720, borderRadius: 54, border: `5px solid ${INK}`, background: "#0B100C", transform: `translateY(${(1 - s) * 200}px)`, opacity: s, fontFamily: FONT, color: INK }}>
        <div style={{ position: "absolute", top: 18, left: "50%", width: 100, height: 22, marginLeft: -50, borderRadius: 12, background: "#000", border: `2px solid ${SX.line}` }} />
        <div style={{ position: "absolute", left: 26, right: 26, top: 66 }}>
          <div style={{ fontSize: 30, fontWeight: 800 }}>City Clinic</div>
          <div style={{ fontSize: 18, color: SX.dim, fontFamily: MONO }}>Dr. Mehta · OPD</div>
        </div>
        <div style={{ position: "absolute", left: 26, right: 26, top: 160, height: 72, borderRadius: 18, background: booked ? "#0F2A12" : G, border: booked ? `3px solid ${G}` : "none", color: booked ? G : "#031003", display: "grid", placeItems: "center", fontSize: 28, fontWeight: 800 }}>{booked ? "✓ Token booked" : "Book token"}</div>
        {tap > 0 ? <div style={{ position: "absolute", left: 190 - 50 * (0.4 + tap), top: 196 - 50 * (0.4 + tap), width: 100 * (0.4 + tap), height: 100 * (0.4 + tap), borderRadius: "50%", border: `4px solid ${G}`, opacity: 1 - tap }} /> : null}
        {booked ? (
          <div style={{ position: "absolute", left: 26, right: 26, top: 256, height: 150, borderRadius: 20, background: SX.amber, color: "#1A1205", display: "flex", flexDirection: "column", alignItems: "center", justifyContent: "center", transform: `scale(${Math.min(1, sp(at(26) + 4))})` }}>
            <div style={{ fontSize: 18, fontFamily: MONO, letterSpacing: 3 }}>YOUR TOKEN</div>
            <div style={{ fontSize: 78, fontWeight: 800, lineHeight: 1 }}>#12</div>
          </div>
        ) : null}
        {live ? (
          <div style={{ position: "absolute", left: 26, right: 26, top: 430, borderRadius: 20, border: `2px solid ${SX.line}`, padding: "16px 18px" }}>
            <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
              <span style={{ fontSize: 18, fontFamily: MONO, color: G }}>● LIVE</span>
              <span style={{ fontSize: 18, color: SX.dim }}>Now serving</span>
            </div>
            <div style={{ fontSize: 64, fontWeight: 800, color: INK, marginTop: 4 }}>#{serving}</div>
            <div style={{ marginTop: 10, height: 12, borderRadius: 6, background: "#1A241D" }}>
              <div style={{ width: `${((serving - 8) / 4) * 100}%`, height: "100%", borderRadius: 6, background: G }} />
            </div>
            <div style={{ marginTop: 10, fontSize: 20, color: SX.dim }}>Aapki baari ~{(12 - serving) * 5} min mein</div>
          </div>
        ) : null}
      </div>
    </>
  );
};

const HubScene: React.FC = () => {
  const { frame } = useA();
  const spokes = [[CX - 270, 1180, at(43), <ClinicI key="c" />, "Clinics"], [CX, 1220, at(44), <SalonI key="s" />, "Salons"], [CX + 270, 1180, at(46), <GearI key="g" />, "Service"]] as const;
  const hubY = 860;
  return (
    <>
      <svg width={1080} height={1920} style={{ position: "absolute", left: 0, top: 0 }}>
        {spokes.map(([x, y, a], k) => frame >= a ? <line key={k} x1={CX} y1={hubY} x2={x} y2={y - 70} stroke={G} strokeWidth={4} strokeDasharray="12 10" strokeDashoffset={-frame * 2} /> : null)}
        {frame >= at(49) ? [CX - 180, CX - 60, CX + 60, CX + 180].map((x, k) => <line key={k} x1={CX} y1={hubY} x2={x} y2={720} stroke={SX.amber} strokeWidth={3} strokeDasharray="8 8" strokeDashoffset={frame * 2} />) : null}
      </svg>
      <Icon x={CX} y={hubY} size={200} a={at(41)} glow>
        <circle cx="32" cy="32" r="28" fill="#0B100C" stroke={G} strokeWidth="3" />
        <path d="M35 12 20 36h11l-3 16 16-25H33z" fill={G} />
      </Icon>
      {spokes.map(([x, y, a, ic, label]) => (
        <React.Fragment key={label}>
          <Icon x={x} y={y} size={140} a={a}>{ic}</Icon>
          {frame >= a ? <div style={{ position: "absolute", left: x - 90, width: 180, top: y + 80, textAlign: "center", fontFamily: MONO, fontSize: 22, color: SX.dim }}>{label}</div> : null}
        </React.Fragment>
      ))}
      {[CX - 180, CX - 60, CX + 60, CX + 180].map((x, k) => <Person key={k} x={x} y={700} c={[SX.amber, "#4C7DFF", SX.red, SX.amber][k]} a={at(49) + k * 3} size={64} />)}
    </>
  );
};

const MoneyScene: React.FC = () => {
  const { frame, sp } = useA();
  const second = frame >= at(59);
  const card = (children: React.ReactNode, a: number) => (
    <div style={{ position: "absolute", left: CX - 300, top: 720, width: 600, borderRadius: 30, border: `3px solid ${SX.line}`, background: SX.card, padding: "30px 34px", fontFamily: FONT, color: INK, transform: `scale(${Math.min(1, sp(a))})` }}>{children}</div>
  );
  if (!second) {
    return card(
      <>
        <div style={{ display: "flex", alignItems: "center", gap: 14 }}>
          <div style={{ width: 64, height: 64, borderRadius: "50%", background: SX.amber, color: "#1A1205", display: "grid", placeItems: "center", fontSize: 36, fontWeight: 800 }}>₹</div>
          <div><div style={{ fontSize: 32, fontWeight: 800 }}>Monthly subscription</div><div style={{ fontSize: 18, color: SX.dim, fontFamily: MONO }}>business ka chhota sa plan</div></div>
        </div>
        {["City Clinic", "Glam Salon", "Quick Service"].map((n, k) => (
          <div key={n} style={{ display: "flex", justifyContent: "space-between", alignItems: "center", marginTop: 20, padding: "14px 18px", borderRadius: 14, border: `2px solid ${SX.line}`, fontSize: 26, fontWeight: 700 }}>
            <span>{n}</span>
            <span style={{ background: frame >= at(57) + k * 4 ? G : "#1A241D", color: frame >= at(57) + k * 4 ? "#031003" : SX.dim, borderRadius: 10, padding: "4px 14px", fontSize: 20, fontWeight: 800 }}>{frame >= at(57) + k * 4 ? "✓ Paid" : "…"}</span>
          </div>
        ))}
      </>,
      at(52),
    );
  }
  const w = (a: number, from: number, to: number) => interpolate(frame, [a, a + 14], [from, to], { ...CL, easing: Easing.out(Easing.cubic) });
  return card(
    <>
      <div style={{ fontSize: 32, fontWeight: 800 }}>Waiting time</div>
      <div style={{ marginTop: 24, fontSize: 20, fontFamily: MONO, color: SX.dim }}>PEHLE</div>
      <div style={{ marginTop: 8, height: 40, borderRadius: 12, background: SX.red, width: `${w(at(59), 10, 100)}%`, display: "flex", alignItems: "center", justifyContent: "flex-end", paddingRight: 14, color: "#fff", fontWeight: 800, fontSize: 22, boxSizing: "border-box" }}>2 ghante</div>
      <div style={{ marginTop: 20, fontSize: 20, fontFamily: MONO, color: SX.dim }}>AB</div>
      <div style={{ marginTop: 8, height: 40, borderRadius: 12, background: G, width: `${w(at(62), 0, 22)}%`, display: "flex", alignItems: "center", paddingLeft: 12, color: "#031003", fontWeight: 800, fontSize: 22, boxSizing: "border-box", whiteSpace: "nowrap" }}>15 min</div>
      <div style={{ marginTop: 26, textAlign: "center", background: SX.amber, color: "#1A1205", borderRadius: 14, padding: "12px 0", fontSize: 28, fontWeight: 800, opacity: frame >= at(63) ? 1 : 0, transform: `scale(${Math.min(1, sp(at(63)))})` }}>Time saved!</div>
    </>,
    at(59),
  );
};

const CrowdScene: React.FC = () => {
  const { frame } = useA();
  const cols = 6, rows = 6;
  return (
    <>
      {Array.from({ length: cols * rows }, (_, k) => {
        const r = Math.floor(k / cols), c = k % cols;
        const a = at(65) + k * 1.2;
        const saved = frame >= at(74) + c * 2 + r;
        return <Person key={k} x={CX - 300 + c * 120} y={720 + r * 115} c={saved ? G : [SX.amber, "#4C7DFF", SX.red][k % 3]} a={a} size={76} />;
      })}
    </>
  );
};

const IdeaScene: React.FC = () => {
  const { frame } = useA();
  const arrow = interpolate(frame - at(79), [0, 12], [0, 1], CL);
  return (
    <>
      <Icon x={CX - 270} y={1000} size={210} a={at(78)} vb="0 0 120 160">
        <path d="M60 10c-26 0-44 20-44 42 0 16 9 26 17 34 5 5 7 10 7 16v6h40v-6c0-6 2-11 7-16 8-8 17-18 17-34 0-22-18-42-44-42z" fill="rgba(34,224,28,.2)" stroke={INK} strokeWidth="4" />
        <path d="M44 120h32M46 130h28M52 140h16M46 92 52 60l8 14 8-14 6 32" fill="none" stroke={INK} strokeWidth="4" strokeLinecap="round" />
      </Icon>
      <svg width={200} height={60} style={{ position: "absolute", left: CX - 120, top: 970 }}>
        <path d={`M10 30 H ${10 + 160 * arrow}`} stroke={G} strokeWidth="6" strokeLinecap="round" />
        {arrow > 0.9 ? <path d="M160 14 L182 30 L160 46" fill="none" stroke={G} strokeWidth="6" strokeLinecap="round" strokeLinejoin="round" /> : null}
      </svg>
      <Icon x={CX + 250} y={1000} size={230} a={at(80)}>
        <path d="M8 26h48M12 26l4-14h32l4 14M12 26v30h40V26" {...S} />
        <path d="M8 26c0 5 4 8 8 8s8-3 8-8c0 5 4 8 8 8s8-3 8-8c0 5 4 8 8 8s8-3 8-8" {...S} stroke={G} />
        <rect x="26" y="40" width="12" height="16" {...S} />
      </Icon>
      {frame >= at(85) ? <div style={{ position: "absolute", left: CX - 40, top: 760, fontFamily: FONT, fontWeight: 800, fontSize: 150, color: SX.amber, transform: `translateY(${Math.sin(frame / 5) * 8}px)` }}>?</div> : null}
    </>
  );
};

const CTAScene: React.FC = () => {
  const { frame, sp } = useA();
  const typed = "IDEA".slice(0, Math.round(interpolate(frame, [at(88), at(89) + 6], [0, 4], CL)));
  const posted = frame >= at(90) + 4;
  return (
    <>
      <div style={{ position: "absolute", left: CX - 330, top: 720, width: 660, borderRadius: 30, background: SX.card, border: `3px solid ${G}`, padding: "26px 30px", fontFamily: FONT, color: INK, boxShadow: `0 0 60px ${G}44`, transform: `scale(${Math.min(1, sp(at(87)))})` }}>
        <div style={{ fontSize: 18, fontFamily: MONO, color: G, letterSpacing: 3 }}>COMMENT KARO</div>
        <div style={{ marginTop: 12, display: "flex", alignItems: "center", gap: 12, background: "#18201A", borderRadius: 999, padding: "14px 22px", fontSize: 34, fontWeight: 800 }}>
          <span style={{ flex: 1 }}>{posted ? <span style={{ color: SX.dim, fontWeight: 500 }}>Add a comment…</span> : typed || <span style={{ color: SX.dim, fontWeight: 500 }}>Add a comment…</span>}</span>
          <span style={{ color: G, fontSize: 28 }}>Post</span>
        </div>
        {posted ? <div style={{ marginTop: 14, fontSize: 24, color: G, fontWeight: 700 }}>✓ IDEA · comment ho gaya</div> : null}
      </div>
      {frame >= at(92) ? (
        <div style={{ position: "absolute", left: CX - 330, top: 1000, width: 660, borderRadius: 30, background: "#F2F5F1", padding: "24px 28px", display: "flex", alignItems: "center", gap: 18, fontFamily: FONT, color: "#0A0F0B", transform: `scale(${Math.min(1, sp(at(92)))})` }}>
          <div style={{ width: 96, height: 96, borderRadius: 22, background: "#050806", display: "grid", placeItems: "center" }}><Img src={staticFile(LOGO)} style={{ width: 84, height: 84 }} /></div>
          <div style={{ flex: 1 }}>
            <div style={{ fontSize: 22, fontFamily: MONO, color: SX.green2 }}>PLATFORM BANWANA HAI?</div>
            <div style={{ fontSize: 40, fontWeight: 800 }}>Solvix Web</div>
            <div style={{ fontSize: 20, color: "#4A564C" }}>website · app · booking system</div>
          </div>
        </div>
      ) : null}
      {frame >= at(96) ? (
        <div style={{ position: "absolute", left: CX - 200, top: 1210, width: 400, textAlign: "center", borderRadius: 18, background: frame >= at(98) ? SX.card : G, border: `3px solid ${G}`, color: frame >= at(98) ? G : "#031003", fontFamily: FONT, fontWeight: 800, fontSize: 30, padding: "14px 0", transform: `scale(${Math.min(1, sp(at(96)))})` }}>{frame >= at(98) ? `Following ${myBrand.handle} ✓` : `+ Follow ${myBrand.handle}`}</div>
      ) : null}
    </>
  );
};

// ---------- brand ----------
const BrandTag: React.FC = () => (
  <div style={{ position: "absolute", left: 80, top: 250, display: "flex", alignItems: "center", gap: 10 }}>
    <Img src={staticFile(LOGO)} style={{ width: 44, height: 44 }} />
    <div style={{ fontFamily: FONT, fontWeight: 800, fontSize: 24, color: INK }}>Solvix Web</div>
    <div style={{ fontFamily: MONO, fontSize: 18, color: SX.dim, marginLeft: 6 }}>· startup idea</div>
  </div>
);

// ---------- sound ----------
const SFX: Cue[] = [
  { at: 2, name: "whoosh", vol: 0.3 },
  { at: at(3), name: "success", vol: 0.4 },
  ...HEADS.slice(1).map((h) => ({ at: h.at, name: "whoosh", vol: 0.22 })),
  { at: at(8), name: "pop", vol: 0.4 },
  { at: at(10), name: "pop", vol: 0.4 },
  ...[0, 1, 2, 3, 4, 5, 6].map((k) => ({ at: at(12) + k * 3, name: "pop", vol: 0.22 })),
  { at: at(16), name: "tick", vol: 0.35, len: 40 },
  { at: at(16) + 4, name: "buzz", vol: 0.2 },
  { at: at(21), name: "pop", vol: 0.45 },
  { at: at(26), name: "click", vol: 0.55 },
  { at: at(26) + 4, name: "success", vol: 0.4 },
  { at: at(31), name: "ui", vol: 0.4 },
  { at: at(34), name: "ui", vol: 0.4 },
  { at: at(41), name: "impact", vol: 0.4 },
  ...[at(43), at(44), at(46)].map((a) => ({ at: a, name: "pop", vol: 0.4 })),
  { at: at(49), name: "whoosh", vol: 0.3 },
  ...[0, 1, 2].map((k) => ({ at: at(57) + k * 4, name: "tick", vol: 0.35 })),
  { at: at(59), name: "whoosh", vol: 0.3 },
  { at: at(63), name: "success", vol: 0.4 },
  { at: at(65), name: "typing", vol: 0.15, len: 40 },
  { at: at(74), name: "success", vol: 0.35 },
  { at: at(79), name: "whoosh", vol: 0.35 },
  { at: at(85), name: "pop", vol: 0.45 },
  { at: at(88), name: "typing", vol: 0.3, len: 22 },
  { at: at(90) + 4, name: "message", vol: 0.5 },
  { at: at(92), name: "pop", vol: 0.45 },
  { at: at(98), name: "success", vol: 0.4 },
];

export const Reel: React.FC<ReelProps> = ({ debugSafeZones, probe }) => (
  <div style={{ position: "absolute", inset: 0, overflow: "hidden" }}>
    <SolvixBackdrop glowY={58} />
    <SoundTrack voice="reels/solvix-startup-idea/vo.wav" music="music/sleepy-cat.mp3" words={words} cues={SFX} duration={durationInFrames} musicVol={0.18} />
    <BrandTag />
    <Headline />
    <Scene from={0} to={at(7)} name="idea"><BulbScene /></Scene>
    <Scene from={at(7)} to={at(20)} name="wait"><WaitScene /></Scene>
    <Scene from={at(20)} to={at(24)} name="home"><HomeScene /></Scene>
    <Scene from={at(24)} to={at(37)} name="queue"><QueueScene /></Scene>
    <Scene from={at(37)} to={at(52)} name="platform"><HubScene /></Scene>
    <Scene from={at(52)} to={at(65)} name="money"><MoneyScene /></Scene>
    <Scene from={at(65)} to={at(78)} name="crowd"><CrowdScene /></Scene>
    <Scene from={at(78)} to={at(87)} name="ask"><IdeaScene /></Scene>
    <Scene from={at(87)} to={durationInFrames} name="cta"><CTAScene /></Scene>
    <Captions words={words} lines={[0, 7, 20, 28, 37, 52, 65, 78, 87]} top={1410} hi={new Set([3, 4, 16, 17, 25, 26, 31, 41, 57, 62, 63, 74, 83, 85, 89, 96, 97])} size={38} />
    {debugSafeZones ? <SafeZones /> : null}
    {probe ? <LayoutProbe /> : null}
  </div>
);
