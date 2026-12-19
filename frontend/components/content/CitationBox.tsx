'use client';

import { useState } from 'react';

type Props = {
  citationText?: string | null;
  bibtex?: string | null;
};

export function CitationBox({ citationText, bibtex }: Props) {
  const [copied, setCopied] = useState<'apa' | 'bib' | null>(null);

  if (!citationText && !bibtex) {
    return null;
  }

  const copy = async (text: string, kind: 'apa' | 'bib') => {
    await navigator.clipboard.writeText(text);
    setCopied(kind);
    setTimeout(() => setCopied(null), 2000);
  };

  return (
    <div className="space-y-4 border border-border bg-surface p-5">
      <h2 className="text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        Cite this work
      </h2>

      {citationText ? (
        <div>
          <p className="text-sm text-fg-secondary">{citationText}</p>
          <button
            type="button"
            onClick={() => void copy(citationText, 'apa')}
            className="mt-2 border border-border-strong px-3 py-1 text-xs font-medium hover:bg-surface-2"
          >
            {copied === 'apa' ? 'Copied Citation' : 'Copy Citation'}
          </button>
        </div>
      ) : null}

      {bibtex ? (
        <div>
          <pre className="overflow-x-auto border border-border bg-bg p-3 font-mono text-xs text-fg-secondary">
            {bibtex}
          </pre>
          <button
            type="button"
            onClick={() => void copy(bibtex, 'bib')}
            className="mt-2 border border-border-strong px-3 py-1 text-xs font-medium hover:bg-surface-2"
          >
            {copied === 'bib' ? 'Copied BibTeX' : 'Copy BibTeX'}
          </button>
        </div>
      ) : null}
    </div>
  );
}
