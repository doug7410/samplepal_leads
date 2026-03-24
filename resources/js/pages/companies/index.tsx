import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { DebouncedInput } from '@/components/ui/debounced-input';
import { Pagination } from '@/components/ui/pagination';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, ArrowUpDown, Plus, Search, Trash2, X } from 'lucide-react';
import { useCallback, useState } from 'react';

interface Company {
    id: number;
    name: string;
    territories_count: number;
    contacts_count: number;
    deleted_at: string | null;
}

interface CompaniesIndexProps {
    companies: {
        data: Company[];
        current_page: number;
        per_page: number;
        from: number;
        to: number;
        total: number;
        links: Array<{
            url: string | null;
            label: string;
            active: boolean;
        }>;
    };
    filters: {
        search: string;
    };
    sort: {
        field: string;
        direction: string;
    };
}

interface SortHeaderProps {
    field: string;
    label: string;
    currentSortField: string;
    currentSortDirection: string;
    onSort: (field: string) => void;
    className?: string;
}

const SortHeader = ({ field, label, currentSortField, currentSortDirection, onSort, className = '' }: SortHeaderProps) => {
    const isActive = currentSortField === field;
    const icon = isActive ? (
        currentSortDirection === 'asc' ? (
            <ArrowUp className="ml-1 h-4 w-4" />
        ) : (
            <ArrowDown className="ml-1 h-4 w-4" />
        )
    ) : (
        <ArrowUpDown className="ml-1 h-4 w-4 opacity-50" />
    );

    return (
        <th className={`px-4 py-3 ${className}`}>
            <button
                className={`inline-flex items-center text-sm font-medium text-neutral-500 hover:text-neutral-700 dark:text-neutral-400 dark:hover:text-neutral-300 ${className}`}
                onClick={() => onSort(field)}
            >
                {label}
                {icon}
            </button>
        </th>
    );
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Companies', href: '/companies' },
];

export default function CompaniesIndex({ companies, filters, sort }: CompaniesIndexProps) {
    const [search, setSearch] = useState(filters.search || '');

    const handleSort = (field: string) => {
        const direction = sort.field === field && sort.direction === 'asc' ? 'desc' : 'asc';

        router.get(
            route('companies.index'),
            {
                search: filters.search,
                sort: field,
                direction,
            },
            {
                preserveState: true,
                preserveScroll: true,
                only: ['companies', 'sort'],
            },
        );
    };

    const applySearch = useCallback(() => {
        router.get(
            route('companies.index'),
            { search },
            {
                preserveState: true,
                preserveScroll: true,
            },
        );
    }, [search]);

    const clearSearch = useCallback(() => {
        setSearch('');
        router.get(route('companies.index'), {}, { preserveState: true, preserveScroll: true });
    }, []);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Companies" />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex items-center justify-between">
                    <h1 className="text-2xl font-bold">Companies</h1>
                    <Button asChild>
                        <Link href={route('companies.create')}>
                            <Plus size={16} />
                            <span>Add Company</span>
                        </Link>
                    </Button>
                </div>

                <Card className="mb-4 p-4">
                    <div className="flex max-w-[400px] flex-col space-y-4">
                        <div className="flex items-center gap-2">
                            <Search size={16} className="text-neutral-500" />
                            <h2 className="text-sm font-medium">Search Companies</h2>
                        </div>
                        <div className="relative">
                            <DebouncedInput
                                type="text"
                                placeholder="Search by company name..."
                                value={search}
                                onChange={(value) => setSearch(value)}
                                onKeyDown={(e) => {
                                    if (e.key === 'Enter') applySearch();
                                }}
                                className="pr-8"
                                debounceTime={500}
                            />
                            {search && (
                                <button
                                    type="button"
                                    onClick={clearSearch}
                                    className="absolute top-1/2 right-2 -translate-y-1/2 text-neutral-400 hover:text-neutral-600"
                                >
                                    <X size={16} />
                                </button>
                            )}
                        </div>
                        <div>
                            <Button onClick={applySearch} size="sm">
                                Apply
                            </Button>
                        </div>
                    </div>
                </Card>

                <Card className="overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full">
                            <thead>
                                <tr className="border-b bg-neutral-50 text-left text-sm font-medium text-neutral-500 dark:border-neutral-700 dark:bg-neutral-800">
                                    <SortHeader
                                        field="name"
                                        label="Name"
                                        currentSortField={sort.field}
                                        currentSortDirection={sort.direction}
                                        onSort={handleSort}
                                    />
                                    <SortHeader
                                        field="territories_count"
                                        label="Territories"
                                        currentSortField={sort.field}
                                        currentSortDirection={sort.direction}
                                        onSort={handleSort}
                                        className="text-center"
                                    />
                                    <SortHeader
                                        field="contacts_count"
                                        label="Contacts"
                                        currentSortField={sort.field}
                                        currentSortDirection={sort.direction}
                                        onSort={handleSort}
                                        className="text-center"
                                    />
                                    <th className="px-4 py-3">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-neutral-200 dark:divide-neutral-700">
                                {companies.data.map((company) => (
                                    <tr key={company.id} className="hover:bg-neutral-100 dark:hover:bg-neutral-800">
                                        <td className="px-4 py-3 text-sm font-medium whitespace-nowrap">
                                            <div className="flex items-center gap-1.5">
                                                <Link
                                                    href={route('companies.show', company.id)}
                                                    className="text-blue-600 hover:underline dark:text-blue-400"
                                                >
                                                    {company.name}
                                                </Link>
                                                {company.deleted_at && <Badge className="bg-red-100 text-red-800">Deleted</Badge>}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 text-center text-sm whitespace-nowrap">{company.territories_count || 0}</td>
                                        <td className="px-4 py-3 text-center text-sm whitespace-nowrap">{company.contacts_count || 0}</td>
                                        <td className="px-4 py-3 whitespace-nowrap">
                                            {!company.deleted_at && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    className="text-red-600 hover:text-red-700"
                                                    onClick={() => {
                                                        if (
                                                            confirm(
                                                                `Delete "${company.name}"? Contacts from this company will be excluded from future campaigns.`,
                                                            )
                                                        ) {
                                                            router.delete(route('companies.destroy', { company: company.id }));
                                                        }
                                                    }}
                                                >
                                                    <Trash2 size={16} />
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}

                                {companies.data.length === 0 && (
                                    <tr>
                                        <td colSpan={4} className="px-4 py-6 text-center text-neutral-500">
                                            {filters.search ? <p>No companies found matching "{filters.search}"</p> : 'No companies found'}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {companies.data.length > 0 && (
                        <div className="border-t border-neutral-200 px-4 dark:border-neutral-700">
                            <Pagination
                                total={companies.total}
                                perPage={companies.per_page}
                                currentPage={companies.current_page}
                                from={companies.from}
                                to={companies.to}
                                links={companies.links}
                                preserveScroll={true}
                                preserveState={true}
                                only={['companies', 'sort']}
                            />
                        </div>
                    )}
                </Card>
            </div>
        </AppLayout>
    );
}
