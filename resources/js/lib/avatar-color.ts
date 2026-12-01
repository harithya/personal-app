const palette = [
    'bg-blue-500',
    'bg-violet-500',
    'bg-orange-500',
    'bg-emerald-500',
    'bg-rose-500',
    'bg-cyan-500',
    'bg-amber-500',
    'bg-indigo-500',
];

export function avatarColor(seed: string): string {
    let hash = 0;

    for (const character of seed) {
        hash = (hash * 31 + character.charCodeAt(0)) % palette.length;
    }

    return palette[hash] ?? palette[0];
}
