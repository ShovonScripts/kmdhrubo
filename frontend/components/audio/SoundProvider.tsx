'use client';

import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useRef,
  useState,
  type ReactNode,
} from 'react';

const STORAGE_KEY = 'kmd:sound';

type SoundContextValue = {
  enabled: boolean;
  toggle: () => void;
  playClick: () => void;
};

const SoundContext = createContext<SoundContextValue>({
  enabled: true,
  toggle: () => {},
  playClick: () => {},
});

export function SoundProvider({ children }: { children: ReactNode }) {
  const [enabled, setEnabled] = useState<boolean>(() => {
    if (typeof window === 'undefined') return true;
    return window.localStorage.getItem(STORAGE_KEY) !== 'off';
  });

  const audioCtxRef = useRef<AudioContext | null>(null);
  const noiseBufferRef = useRef<AudioBuffer | null>(null);

  const getContext = useCallback((): AudioContext | null => {
    if (typeof window === 'undefined') return null;
    const Ctx =
      window.AudioContext ||
      (window as unknown as { webkitAudioContext?: typeof AudioContext })
        .webkitAudioContext;
    if (!Ctx) return null;
    if (!audioCtxRef.current) {
      audioCtxRef.current = new Ctx();
    }
    return audioCtxRef.current;
  }, []);

  const getNoiseBuffer = useCallback((ctx: AudioContext): AudioBuffer => {
    if (
      noiseBufferRef.current &&
      noiseBufferRef.current.sampleRate === ctx.sampleRate
    ) {
      return noiseBufferRef.current;
    }
    const length = Math.floor(ctx.sampleRate * 0.02); // 20ms burst
    const buffer = ctx.createBuffer(1, length, ctx.sampleRate);
    const data = buffer.getChannelData(0);
    for (let i = 0; i < length; i++) {
      data[i] = (Math.random() * 2 - 1) * Math.exp(-i / (length * 0.25));
    }
    noiseBufferRef.current = buffer;
    return buffer;
  }, []);

  const triggerClickSound = useCallback(
    (ctx: AudioContext) => {
      const now = ctx.currentTime;

      const master = ctx.createGain();
      master.gain.setValueAtTime(0.85, now);
      master.connect(ctx.destination);

      // 1. Crisp switch transient (filtered noise snap)
      const noise = ctx.createBufferSource();
      noise.buffer = getNoiseBuffer(ctx);

      const bandpass = ctx.createBiquadFilter();
      bandpass.type = 'bandpass';
      bandpass.frequency.setValueAtTime(2400, now);
      bandpass.Q.setValueAtTime(1.6, now);

      const noiseGain = ctx.createGain();
      noiseGain.gain.setValueAtTime(0.38, now);
      noiseGain.gain.exponentialRampToValueAtTime(0.001, now + 0.014);

      noise.connect(bandpass);
      bandpass.connect(noiseGain);
      noiseGain.connect(master);

      noise.start(now);
      noise.stop(now + 0.016);

      // 2. Tactile button body pop
      const osc = ctx.createOscillator();
      const oscGain = ctx.createGain();

      osc.type = 'sine';
      osc.frequency.setValueAtTime(920, now);
      osc.frequency.exponentialRampToValueAtTime(220, now + 0.026);

      oscGain.gain.setValueAtTime(0.28, now);
      oscGain.gain.exponentialRampToValueAtTime(0.001, now + 0.028);

      osc.connect(oscGain);
      oscGain.connect(master);

      osc.start(now);
      osc.stop(now + 0.03);
    },
    [getNoiseBuffer]
  );

  const playClick = useCallback(
    (force = false) => {
      if (!enabled && !force) return;
      const ctx = getContext();
      if (!ctx) return;

      if (ctx.state === 'suspended') {
        void ctx.resume().then(() => {
          triggerClickSound(ctx);
        });
        return;
      }

      triggerClickSound(ctx);
    },
    [enabled, getContext, triggerClickSound]
  );

  const toggle = useCallback(() => {
    setEnabled((prev) => {
      const next = !prev;
      window.localStorage.setItem(STORAGE_KEY, next ? 'on' : 'off');
      if (next) {
        playClick(true);
      }
      return next;
    });
  }, [playClick]);

  useEffect(() => {
    const selector =
      'a, button, [role="button"], summary, select, input[type="submit"], input[type="checkbox"], input[type="radio"]';

    const onPointerDown = (e: PointerEvent) => {
      if (!enabled) return;
      const target = e.target as HTMLElement | null;
      if (target?.closest(selector)) {
        playClick();
      }
    };

    const onKeyDown = (e: KeyboardEvent) => {
      if (!enabled) return;
      if (e.key !== 'Enter' && e.key !== ' ') return;
      const target = e.target as HTMLElement | null;
      if (target?.closest(selector)) {
        playClick();
      }
    };

    document.addEventListener('pointerdown', onPointerDown, { passive: true });
    document.addEventListener('keydown', onKeyDown, { passive: true });
    return () => {
      document.removeEventListener('pointerdown', onPointerDown);
      document.removeEventListener('keydown', onKeyDown);
    };
  }, [enabled, playClick]);

  return (
    <SoundContext.Provider value={{ enabled, toggle, playClick }}>
      {children}
    </SoundContext.Provider>
  );
}

export function useSound(): SoundContextValue {
  return useContext(SoundContext);
}
