import type { BoardColumn, Lead, LeadStatusValue } from '@/types/crm';

/** Move a card to the top of another column, adjusting counts and budgets. */
export function moveCard(
    columns: BoardColumn[],
    lead: Lead,
    to: LeadStatusValue,
): BoardColumn[] {
    const target = columns.find((c) => c.status.value === to);

    if (!target) {
        return columns;
    }

    const value = lead.budgetTo ?? lead.budgetFrom ?? 0;
    const moved: Lead = { ...lead, status: target.status };

    return columns.map((c) => {
        if (c.status.value === lead.status.value) {
            return {
                ...c,
                count: c.count - 1,
                budget: c.budget - value,
                leads: c.leads.filter((l) => l.id !== lead.id),
            };
        }

        if (c.status.value === to) {
            return {
                ...c,
                count: c.count + 1,
                budget: c.budget + value,
                leads: [moved, ...c.leads],
            };
        }

        return c;
    });
}
