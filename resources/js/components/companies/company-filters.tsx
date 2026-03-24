import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { DebouncedInput } from '@/components/ui/debounced-input';
import { router } from '@inertiajs/react';
import { Search, X } from 'lucide-react';
import React, { memo, useCallback, useState } from 'react';

interface CompanyFiltersProps {
    initialFilters: {
        search: string;
    };
}

function CompanyFiltersComponent({ initialFilters }: CompanyFiltersProps) {
    const [filters, setFilters] = useState({
        search: initialFilters.search || '',
    });

    const [isSubmitting, setIsSubmitting] = useState(false);

    const clearSearch = useCallback(() => {
        setFilters((prev) => ({ ...prev, search: '' }));
    }, []);

    const applyFilters = useCallback(() => {
        setIsSubmitting(true);

        router.get(
            route('companies.index'),
            {
                search: filters.search,
            },
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => setIsSubmitting(false),
            },
        );
    }, [filters]);

    const resetFilters = useCallback(() => {
        setIsSubmitting(true);
        setFilters({ search: '' });

        router.visit(route('companies.index'), {
            replace: true,
            preserveState: true,
            preserveScroll: true,
            only: ['companies'],
            onFinish: () => setIsSubmitting(false),
        });
    }, []);

    const hasActiveFilters = !!filters.search;

    return (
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
                        value={filters.search}
                        onChange={(value) => setFilters((prev) => ({ ...prev, search: value }))}
                        onKeyDown={(e: React.KeyboardEvent<HTMLInputElement>) => {
                            if (e.key === 'Enter') applyFilters();
                        }}
                        className="pr-8"
                        debounceTime={500}
                    />
                    {filters.search && (
                        <button
                            type="button"
                            onClick={clearSearch}
                            className="absolute top-1/2 right-2 -translate-y-1/2 text-neutral-400 hover:text-neutral-600"
                        >
                            <X size={16} />
                        </button>
                    )}
                </div>

                <div className="mt-2 flex items-center gap-3">
                    <Button onClick={applyFilters} disabled={isSubmitting} size="sm">
                        Apply
                    </Button>
                    {hasActiveFilters && (
                        <Button onClick={resetFilters} disabled={isSubmitting} size="sm" variant="outline">
                            Reset
                        </Button>
                    )}
                </div>
            </div>
        </Card>
    );
}

export const CompanyFilters = memo(CompanyFiltersComponent);
