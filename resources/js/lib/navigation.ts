import {
    BarChart3,
    BookOpen,
    Brain,
    Bot,
    CalendarRange,
    ClipboardCheck,
    Dumbbell,
    FileText,
    LayoutGrid,
    NotebookPen,
} from '@lucide/vue';
import { dashboard } from '@/routes';
import { index as assessments } from '@/routes/assessments';
import { index as evaluation } from '@/routes/evaluation';
import { index as library } from '@/routes/library';
import { index as notebook } from '@/routes/notebook';
import { show as program } from '@/routes/program';
import { index as progress } from '@/routes/progress';
import { index as reports } from '@/routes/reports';
import { index as training } from '@/routes/training';
import { index as tutor } from '@/routes/tutor';
import type { NavItem } from '@/types';

/**
 * Main navigation (sidebar on desktop). `mobile` marks the four items of the bottom bar (with their short
 * label); the rest go to the bar's «Más» sheet.
 */
export const mainNav: (NavItem & { mobile?: string })[] = [
    { title: 'Inicio', href: dashboard(), icon: LayoutGrid, mobile: 'Inicio' },
    { title: 'Mi programa', href: program(), icon: CalendarRange },
    {
        title: 'Entrenar',
        href: training(),
        icon: Dumbbell,
        mobile: 'Entrenar',
    },
    {
        title: 'Evaluación Cognitiva',
        href: evaluation(),
        icon: Brain,
        mobile: 'Evaluar',
    },
    {
        title: 'Mi progreso',
        href: progress(),
        icon: BarChart3,
        mobile: 'Progreso',
    },
    { title: 'Biblioteca', href: library(), icon: BookOpen },
    { title: 'Cuaderno', href: notebook(), icon: NotebookPen },
    { title: 'Informes', href: reports(), icon: FileText },
    { title: 'Tutor IA', href: tutor(), icon: Bot },
    {
        title: 'Revisiones del entrenamiento',
        href: assessments(),
        icon: ClipboardCheck,
    },
];
