// Reel "solvix-seo-types" (~50 s, 1080x1920): "SEO ke 40 types" — Riya (Solvix presenter) asks, then six category
// cards fill up item by item on the spoken words with a running "n / 40 types" counter; Comment SEO CTA.
// Solvix logo colours (black + neon green). Own list and grouping (includes Flipkart and Play Store for India).
// Every animation is keyed to word indices, so the real voice (ElevenLabs Sarah, female -> female character)
// drops in without touching this file: npm run voice:timed -- solvix-seo-types --voice EXAVITQu4vr4xnSDxMaL
import React from "react";
import { Img, interpolate, staticFile, useVideoConfig } from "remotion";
import { brand as myBrand } from "../../brand";
import { type ReelProps } from "../../components";
import { LayoutProbe } from "../../components/probe";
import { SafeZones } from "../../components/SafeZones";
import { CL, FONT, LOGO, MONO, SolvixBackdrop, SoundTrack, SX, useA, type Cue } from "../../components/solvix";
import { Toon, type PoseCue } from "../../components/toon";
import { timing } from "../../timing";
import mouth from "../../../public/reels/solvix-seo-types/mouth.json";
import words from "../../../public/reels/solvix-seo-types/captions.words.json";

export const t = timing(words);
const at = (i: number) => t.at(i, 0);
export const durationInFrames = t.duration(1.0);
const G = SX.green;
const W = words as { word: string; start: number; end: number }[];

// ---------- the list: [label, word index where it is said] ----------
type Cat = { n: number; name: string; at: number; to: number; cols: 1 | 2; items: [string, number][] };
const CATS: Cat[] = [
  { n: 1, name: "BASIC SEO", at: 19, to: 31, cols: 1, items: [["On-Page SEO", 22], ["Off-Page SEO", 23], ["Technical SEO", 24], ["Content SEO", 25], ["Link Building", 26], ["Internal Linking", 29]] },
  { n: 2, name: "BUSINESS SEO", at: 31, to: 43, cols: 1, items: [["Local SEO", 34], ["International SEO", 35], ["Multi-language SEO", 36], ["Ecommerce SEO", 37], ["B2B SEO", 38], ["Enterprise SEO", 39], ["Franchise SEO", 41]] },
  { n: 3, name: "SEARCH SEO", at: 43, to: 56, cols: 1, items: [["Mobile SEO", 46], ["Voice SEO", 47], ["Video SEO", 48], ["Image SEO", 49], ["News SEO", 50], ["Featured Snippet SEO", 51], ["Zero-Click SEO", 54]] },
  { n: 4, name: "PLATFORM SEO", at: 56, to: 73, cols: 2, items: [["YouTube SEO", 59], ["Google Maps SEO", 60], ["Amazon SEO", 62], ["Flipkart SEO", 63], ["Shopify SEO", 64], ["WordPress SEO", 65], ["App Store SEO", 66], ["Play Store SEO", 68], ["Pinterest SEO", 70], ["LinkedIn SEO", 72]] },
  { n: 5, name: "STRATEGY", at: 73, to: 86, cols: 1, items: [["White Hat SEO", 75], ["Black Hat SEO", 77], ["Gray Hat SEO", 79], ["Negative SEO", 81], ["Programmatic SEO", 84]] },
  { n: 6, name: "AI SEO", at: 86, to: 99, cols: 1, items: [["AEO", 89], ["GEO", 90], ["LLM SEO", 91], ["AI Overview SEO", 93], ["ChatGPT SEO", 97]] },
];
const ALL = CATS.flatMap((c) => c.items.map(([, w]) => w));
const TOTAL = ALL.length; // 40

const useSpeaking = () => {
  const { frame } = useA();
  const { fps } = useVideoConfig();
  return W.some((w) => frame / fps >= w.start - 0.05 && frame / fps <= w.end + 0.1);
};
const CUES: PoseCue[] = [
  { at: 0, pose: "chin", mood: "doubt" },
  { at: at(6), pose: "explain", mood: "happy" },
  { at: at(9), pose: "point", mood: "happy" },
  { at: at(99), pose: "thumbs", mood: "happy" },
  { at: at(101), pose: "explain", mood: "happy" },
];

// ---------- top pill + category dots ----------
const TopPill: React.FC = () => {
  const { frame } = useA();
  let ci = -1;
  CATS.forEach((c, k) => { if (frame >= at(c.at)) ci = k; });
  return (
    <div style={{ position: "absolute", left: 70, right: 130, top: 250, display: "flex", flexDirection: "column", alignItems: "center", gap: 12 }}>
      <div style={{ background: "#050806", border: `2px solid ${G}`, borderRadius: 12, padding: "8px 20px", fontFamily: FONT, fontWeight: 800, fontSize: 34, color: SX.ink, letterSpacing: 1, boxShadow: `0 0 30px ${G}44` }}>
        <span style={{ background: G, color: "#031003", borderRadius: 6, padding: "0 8px", marginRight: 10 }}>40</span>TYPES OF SEO
      </div>
      <div style={{ display: "flex", gap: 8 }}>
        {CATS.map((c, k) => <div key={c.n} style={{ width: k === ci ? 34 : 12, height: 12, borderRadius: 6, background: k <= ci ? G : SX.line }} />)}
      </div>
    </div>
  );
};

// ---------- presenter (intro + outro) ----------
const chunks = (from: number, to: number) => {
  const out: number[][] = [];
  let cur: number[] = [];
  for (let i = from; i < to; i++) {
    cur.push(i);
    if (cur.length >= 3 || /[,.:?!—]$/.test(W[i].word) || i === to - 1) { out.push(cur); cur = []; }
  }
  return out;
};
const INTRO_CHUNKS = chunks(0, 19);
const OUTRO_CHUNKS = chunks(99, W.length);
const BigWords: React.FC<{ list: number[][]; top: number; size?: number }> = ({ list, top, size = 84 }) => {
  const { frame } = useA();
  const { fps } = useVideoConfig();
  const tt = frame / fps;
  let ci = -1;
  list.forEach((c, k) => { if (W[c[0]].start <= tt) ci = k; });
  if (ci < 0) return null;
  const c = list[ci];
  return (
    <div data-el="title" data-kind="content" style={{ position: "absolute", left: 70, right: 130, top, height: 110, display: "flex", justifyContent: "center", alignItems: "center", gap: 18 }}>
      {c.map((i) => {
        const p = interpolate(tt - W[i].start, [0, 0.1], [0, 1], CL);
        const hot = /^\d|40|SEO/.test(W[i].word);
        return (
          <span key={i} style={{ fontFamily: FONT, fontWeight: 800, fontSize: size, letterSpacing: -1, textTransform: "uppercase", color: hot ? G : SX.ink, opacity: tt >= W[i].start ? 0.3 + 0.7 * p : 0, transform: `scale(${0.85 + 0.15 * p})`, WebkitTextStroke: "2px #031003", textShadow: "0 6px 0 #031003, 0 0 30px rgba(0,0,0,.7)", whiteSpace: "nowrap" }}>
            {W[i].word.replace(/[,.:?!—]+$/u, "")}
          </span>
        );
      })}
    </div>
  );
};
const Presenter: React.FC<{ from: number; to: number; name: string; list: number[][]; size?: number; capTop: number; riyaTop: number }> = ({ from, to, name, list, size, capTop, riyaTop }) => {
  const { frame, sp } = useA();
  const speaking = useSpeaking();
  if (frame < from - 3 || frame >= to) return null;
  const o = interpolate(frame, [from - 3, from + 3, to - 5, to], [0, 1, 1, 0], CL);
  return (
    <div data-scene={name} style={{ position: "absolute", inset: 0, opacity: o }}>
      <div style={{ position: "absolute", left: 505 - 260, top: riyaTop, transform: `translateY(${(1 - Math.min(1, sp(from))) * 120}px)` }}>
        <Toon who="riya" mouth={mouth as number[]} cues={CUES} speaking={speaking} scale={1.24} lookRight={false} />
      </div>
      <div data-el="card" data-kind="content" style={{ position: "absolute", left: 270, top: riyaTop + 40, width: 480, height: Math.min(520, 1530 - riyaTop - 40) }} />
      <BigWords list={list} top={capTop} size={size} />
    </div>
  );
};

/** "5? 10? 20?" bubbles that pop next to Riya in the hook. */
const Guesses: React.FC = () => {
  const { frame, sp } = useA();
  if (frame >= at(9)) return null;
  return (
    <>
      {([["5", 6, 800], ["10", 7, 930], ["20", 8, 1060]] as const).map(([n, w, y]) => frame >= at(w) ? (
        <div key={n} data-el="sticker" data-kind="content" style={{ position: "absolute", left: 790, top: y, width: 110, height: 110, borderRadius: "50%", background: n === "20" ? G : SX.card, border: `3px solid ${G}`, color: n === "20" ? "#031003" : SX.ink, display: "grid", placeItems: "center", fontFamily: FONT, fontWeight: 800, fontSize: 46, transform: `scale(${Math.min(1, sp(at(w), { damping: 9, stiffness: 240, mass: 0.5 }))})` }}>{n}</div>
      ) : null)}
    </>
  );
};

// ---------- category cards ----------
const CatCard: React.FC<{ c: Cat }> = ({ c }) => {
  const { frame, sp } = useA();
  const from = at(c.at), to = at(c.to);
  if (frame < from - 3 || frame >= to) return null;
  const s = Math.min(1, sp(from - 3, { damping: 15, stiffness: 170, mass: 0.7 }));
  const out = interpolate(frame, [to - 5, to], [0, 1], CL);
  const two = c.cols === 2;
  return (
    <div data-scene={`cat-${c.n}`} style={{ position: "absolute", inset: 0, opacity: s * (1 - out), transform: `translateY(${(1 - s) * 60 - out * 30}px)` }}>
      <div style={{ position: "absolute", left: 70, right: 130, top: 420, display: "flex", justifyContent: "center", alignItems: "center", gap: 14, fontFamily: FONT, fontWeight: 800, fontSize: 52, color: SX.ink }}>
        <span style={{ width: 62, height: 62, borderRadius: "50%", background: G, color: "#031003", display: "grid", placeItems: "center", fontSize: 36 }}>{c.n}</span>
        {c.name}
      </div>
      <div data-el="card" data-kind="content" style={{ position: "absolute", left: 90, right: 150, top: 520, background: SX.card, border: `2px solid ${SX.line}`, borderRadius: 30, padding: two ? "24px 22px" : "26px 30px", boxShadow: `0 30px 80px rgba(0,0,0,.6), 0 0 60px ${G}1A`, display: "grid", gridTemplateColumns: two ? "1fr 1fr" : "1fr", gap: two ? "12px 14px" : 12 }}>
        {c.items.map(([label, w], k) => {
          const on = frame >= at(w);
          const p = interpolate(frame - at(w), [0, 6], [0, 1], CL);
          const appear = Math.min(1, sp(from - 3 + k * 2, { damping: 14, stiffness: 200, mass: 0.6 }));
          return (
            <div key={label} style={{ position: "relative", height: two ? 74 : 84, borderRadius: 16, display: "flex", alignItems: "center", gap: two ? 10 : 14, padding: two ? "0 12px" : "0 18px", fontFamily: FONT, fontWeight: 800, fontSize: two ? 25 : 38, color: on ? "#031003" : SX.ink, opacity: appear, transform: `translateX(${-(1 - appear) * 30}px)`, whiteSpace: "nowrap" }}>
              <div style={{ position: "absolute", inset: 0, borderRadius: 16, background: G, transformOrigin: "left", transform: `scaleX(${on ? p : 0})`, boxShadow: on ? `0 0 24px ${G}66` : "none" }} />
              <div style={{ position: "relative", width: two ? 30 : 36, height: two ? 30 : 36, borderRadius: "50%", border: `3px solid ${on ? "#031003" : SX.dim}`, background: on ? "#031003" : "transparent", color: G, display: "grid", placeItems: "center", fontSize: two ? 18 : 22, flexShrink: 0 }}>{on ? "✓" : ""}</div>
              <span style={{ position: "relative" }}>{label}</span>
            </div>
          );
        })}
      </div>
    </div>
  );
};

const Counter: React.FC = () => {
  const { frame, sp } = useA();
  if (frame < at(19) - 3 || frame >= at(101)) return null;
  const n = ALL.filter((w) => frame >= at(w)).length;
  const last = ALL.filter((w) => frame >= at(w)).pop();
  const bump = last !== undefined ? 1 + 0.12 * Math.max(0, 1 - (frame - at(last)) / 6) : 1;
  const done = n === TOTAL;
  return (
    <div data-el="sticker" data-kind="content" style={{ position: "absolute", left: 70, right: 130, top: 1350, display: "flex", justifyContent: "center" }}>
      <div style={{ display: "flex", alignItems: "center", gap: 12, background: done ? G : "#0B100C", border: `3px solid ${G}`, borderRadius: 999, padding: "10px 26px", fontFamily: FONT, fontWeight: 800, fontSize: 38, color: done ? "#031003" : SX.ink, transform: `scale(${bump * Math.min(1, sp(at(19)))})`, boxShadow: `0 0 30px ${G}55` }}>
        <span style={{ width: 34, height: 34, borderRadius: 8, background: done ? "#031003" : G, color: done ? G : "#031003", display: "grid", placeItems: "center", fontSize: 22 }}>✓</span>
        {n} / {TOTAL} types
      </div>
    </div>
  );
};

/** "Total 40!" burst. */
const Total: React.FC = () => {
  const { frame, sp } = useA();
  const from = at(99), to = at(101);
  if (frame < from - 2 || frame >= to) return null;
  const s = Math.min(1.08, sp(from, { damping: 8, stiffness: 220, mass: 0.6 }));
  return (
    <div data-scene="total" style={{ position: "absolute", inset: 0 }}>
      <div data-el="card" data-kind="content" style={{ position: "absolute", left: 90, right: 150, top: 560, height: 700, display: "flex", flexDirection: "column", alignItems: "center", justifyContent: "center", fontFamily: FONT, transform: `scale(${s})` }}>
        <div style={{ position: "absolute", width: 600, height: 600, borderRadius: "50%", background: `radial-gradient(circle, ${G}44, transparent 65%)` }} />
        <div style={{ fontFamily: MONO, fontSize: 30, letterSpacing: 6, color: G }}>TOTAL</div>
        <div style={{ fontSize: 330, fontWeight: 800, color: SX.ink, lineHeight: 1, letterSpacing: -14, textShadow: `0 0 60px ${G}88` }}>40</div>
        <div style={{ fontSize: 48, fontWeight: 800, color: SX.ink }}>types of SEO ✓</div>
      </div>
    </div>
  );
};

/** CTA: comment SEO + follow, over Riya. */
const CTA: React.FC = () => {
  const { frame, sp } = useA();
  const from = at(101);
  if (frame < from) return null;
  const typed = "SEO".slice(0, Math.round(interpolate(frame, [at(108), at(110) + 4], [0, 3], CL)));
  return (
    <>
      <div data-el="sticker" data-kind="content" style={{ position: "absolute", left: 110, right: 170, top: 420, background: SX.card, border: `2px solid ${G}`, borderRadius: 24, padding: "16px 22px", display: "flex", alignItems: "center", gap: 14, fontFamily: FONT, color: SX.ink, transform: `scale(${Math.min(1, sp(from))})`, boxShadow: `0 0 40px ${G}33` }}>
        <div style={{ fontSize: 34 }}>💬</div>
        <div style={{ flex: 1 }}>
          <div style={{ fontSize: 32, fontWeight: 800 }}>Comment <span style={{ background: G, color: "#031003", borderRadius: 8, padding: "0 10px" }}>“{typed || "SEO"}”</span></div>
          <div style={{ fontSize: 18, fontFamily: MONO, color: SX.dim }}>poori list + details DM mein</div>
        </div>
      </div>
      {frame >= at(111) ? (
        <div data-el="sticker" data-kind="content" style={{ position: "absolute", left: 110, right: 170, top: 560, background: "#F2F5F1", borderRadius: 20, padding: "12px 18px", display: "flex", alignItems: "center", gap: 12, fontFamily: FONT, color: "#0A0F0B", transform: `scale(${Math.min(1, sp(at(111)))})` }}>
          <div style={{ width: 50, height: 50, borderRadius: 12, background: "#050806", display: "grid", placeItems: "center" }}><Img src={staticFile(LOGO)} style={{ width: 44, height: 44 }} /></div>
          <div style={{ flex: 1, fontSize: 26, fontWeight: 800 }}>{myBrand.handle}</div>
          <div style={{ background: frame >= at(113) ? "#E3F7E1" : SX.green2, color: frame >= at(113) ? SX.green2 : "#fff", borderRadius: 10, padding: "6px 14px", fontSize: 20, fontWeight: 800 }}>{frame >= at(113) ? "Following ✓" : "+ Follow"}</div>
        </div>
      ) : null}
    </>
  );
};

// ---------- sound ----------
const SFX: Cue[] = [
  { at: 2, name: "whoosh", vol: 0.3 },
  ...[6, 7, 8].map((w) => ({ at: at(w), name: "pop", vol: 0.4 })),
  { at: at(15), name: "impact", vol: 0.35 },
  ...CATS.map((c) => ({ at: at(c.at) - 3, name: "whoosh", vol: 0.3 })),
  ...ALL.map((w) => ({ at: at(w), name: "tick", vol: 0.26 })),
  { at: at(99), name: "impact", vol: 0.45 },
  { at: at(99) + 4, name: "success", vol: 0.4 },
  { at: at(101), name: "pop", vol: 0.4 },
  { at: at(108), name: "typing", vol: 0.3, len: 20 },
  { at: at(111), name: "pop", vol: 0.35 },
  { at: at(113), name: "success", vol: 0.35 },
];

export const Reel: React.FC<ReelProps> = ({ debugSafeZones, probe }) => (
  <div style={{ position: "absolute", inset: 0, overflow: "hidden" }}>
    <SolvixBackdrop glowY={52} />
    <SoundTrack voice="reels/solvix-seo-types/vo.wav" music="music/hiphop-02.mp3" words={words} cues={SFX} duration={durationInFrames} musicVol={0.2} />
    <TopPill />
    <Presenter from={0} to={at(19)} name="hook" list={INTRO_CHUNKS} capTop={560} riyaTop={720} />
    <Guesses />
    {CATS.map((c) => <CatCard key={c.n} c={c} />)}
    <Counter />
    <Total />
    <Presenter from={at(101)} to={durationInFrames} name="cta" list={OUTRO_CHUNKS} size={66} capTop={680} riyaTop={820} />
    <CTA />
    {debugSafeZones ? <SafeZones /> : null}
    {probe ? <LayoutProbe /> : null}
  </div>
);

