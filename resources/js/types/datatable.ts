export type DataTableColumn = {
    key: string;
    label: string;
    class?: string;
};

export type DataTablePagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};
