import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import VoteBadge from '@/components/vote-badge';
import { formatFlightDate } from '@/lib/semaphore';
import { cn } from '@/lib/utils';
import { history } from '@/routes/admin';
import {
    destroy as clearDayColor,
    update as updateDayColor,
} from '@/routes/admin/day-color';
import type { VoteColor, VoteCounts } from '@/types';

type DayColor = {
    status: VoteColor | 'waiting';
    fixed: VoteColor | null;
    fixed_by: string | null;
    fixed_at: string | null;
};

const COLOR_OPTIONS: { color: VoteColor; label: string; active: string }[] = [
    {
        color: 'green',
        label: 'Verde',
        active: 'border-emerald-500 bg-emerald-500 text-white',
    },
    {
        color: 'yellow',
        label: 'Amarillo',
        active: 'border-amber-400 bg-amber-400 text-black',
    },
    {
        color: 'red',
        label: 'Rojo',
        active: 'border-red-500 bg-red-500 text-white',
    },
];

function DayColorCard({ date, dayColor }: { date: string; dayColor: DayColor }) {
    const [processing, setProcessing] = useState(false);

    const options = {
        preserveScroll: true,
        onStart: () => setProcessing(true),
        onFinish: () => setProcessing(false),
    };

    const setColor = (color: VoteColor) => {
        if (color === dayColor.fixed) {
            return;
        }

        router.put(updateDayColor.url(), { fecha: date, color }, options);
    };

    const clear = () => {
        if (
            confirm(
                '¿Quitar el color fijo? El día volverá a calcularse con los votos.',
            )
        ) {
            router.delete(clearDayColor.url({ query: { fecha: date } }), options);
        }
    };

    return (
        <div className="space-y-4 rounded-2xl border p-4">
            <div>
                <h3 className="font-semibold">Color del día</h3>
                <p className="text-sm text-muted-foreground">
                    Fija o cambia el color de esta jornada, aunque nadie haya
                    votado. El color fijado manda sobre los votos en el
                    semáforo y en los indicadores.
                </p>
            </div>

            <p className="flex items-center gap-2 text-sm">
                Color actual:
                {dayColor.status === 'waiting' ? (
                    <span className="text-muted-foreground">
                        Sin resultado (no hay votos suficientes)
                    </span>
                ) : (
                    <VoteBadge color={dayColor.status} />
                )}
                <span className="text-muted-foreground">
                    {dayColor.fixed
                        ? `· fijado por ${dayColor.fixed_by ?? 'un usuario eliminado'} el ${dayColor.fixed_at}`
                        : '· calculado con los votos'}
                </span>
            </p>

            <div className="grid gap-2 sm:grid-cols-3">
                {COLOR_OPTIONS.map((option) => (
                    <button
                        key={option.color}
                        type="button"
                        disabled={processing}
                        aria-pressed={dayColor.fixed === option.color}
                        onClick={() => setColor(option.color)}
                        className={cn(
                            'rounded-xl border-2 px-4 py-3 text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-50',
                            dayColor.fixed === option.color
                                ? option.active
                                : 'hover:bg-accent',
                        )}
                    >
                        {option.label}
                    </button>
                ))}
            </div>

            {dayColor.fixed && (
                <Button
                    variant="outline"
                    size="sm"
                    disabled={processing}
                    onClick={clear}
                >
                    Quitar color fijo
                </Button>
            )}
        </div>
    );
}

type Change = {
    id: string;
    is_decision: boolean;
    company: string;
    user_name: string;
    channel: 'web' | 'whatsapp' | null;
    from_color: VoteColor | null;
    to_color: VoteColor | null;
    at: string | null;
};

export default function History({
    date,
    counts,
    dayColor,
    changes,
}: {
    date: string;
    counts: VoteCounts;
    dayColor: DayColor;
    changes: Change[];
}) {
    return (
        <>
            <Head title="Historial de votos" />

            <div className="max-w-3xl space-y-6 p-4">
                <Heading
                    title="Historial de votos"
                    description="Cada voto, cambio de voto y decisión final queda registrado con quién lo hizo y a qué hora."
                />

                <div className="grid max-w-xs gap-2">
                    <Label htmlFor="fecha">Jornada</Label>
                    <Input
                        id="fecha"
                        type="date"
                        value={date}
                        onChange={(event) =>
                            event.target.value &&
                            router.get(
                                history.url({
                                    query: { fecha: event.target.value },
                                }),
                                {},
                                { preserveState: true },
                            )
                        }
                    />
                </div>

                <p className="text-sm text-muted-foreground">
                    <span className="first-letter:uppercase">
                        {formatFlightDate(date)}
                    </span>{' '}
                    · Votos de las empresas: Verde {counts.green} · Amarillo{' '}
                    {counts.yellow} · Rojo {counts.red}
                </p>

                <DayColorCard key={date} date={date} dayColor={dayColor} />

                {changes.length === 0 ? (
                    <p className="rounded-2xl border p-6 text-sm text-muted-foreground">
                        No hay votos registrados en esta jornada.
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border p-4">
                        <table className="w-full text-left text-sm">
                            <thead className="text-muted-foreground">
                                <tr className="border-b">
                                    <th className="py-2 pr-4 font-medium">
                                        Hora
                                    </th>
                                    <th className="py-2 pr-4 font-medium">
                                        Empresa
                                    </th>
                                    <th className="py-2 pr-4 font-medium">
                                        Usuario
                                    </th>
                                    <th className="py-2 font-medium">Voto</th>
                                </tr>
                            </thead>
                            <tbody>
                                {changes.map((change) => (
                                    <tr
                                        key={change.id}
                                        className="border-b last:border-0"
                                    >
                                        <td className="py-2 pr-4 tabular-nums">
                                            {change.at}
                                        </td>
                                        <td
                                            className={cn(
                                                'py-2 pr-4',
                                                change.is_decision &&
                                                    'font-semibold',
                                            )}
                                        >
                                            {change.company}
                                        </td>
                                        <td className="py-2 pr-4">
                                            {change.user_name}
                                            {change.channel === 'whatsapp' && (
                                                <span className="ml-2 rounded-full border px-2 py-0.5 text-xs text-muted-foreground">
                                                    WhatsApp
                                                </span>
                                            )}
                                        </td>
                                        <td className="py-2">
                                            {change.from_color && (
                                                <>
                                                    <VoteBadge
                                                        color={
                                                            change.from_color
                                                        }
                                                    />
                                                    <span className="mx-2 text-muted-foreground">
                                                        →
                                                    </span>
                                                </>
                                            )}
                                            {change.to_color ? (
                                                <VoteBadge
                                                    color={change.to_color}
                                                />
                                            ) : (
                                                <span className="text-muted-foreground">
                                                    Retirada
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}

History.layout = {
    breadcrumbs: [
        {
            title: 'Historial',
            href: history(),
        },
    ],
};
