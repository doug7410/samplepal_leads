import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';

interface TerritoryCreateProps {
    company: {
        id: number;
        name: string;
    };
}

export default function TerritoryCreate({ company }: TerritoryCreateProps) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Companies', href: '/companies' },
        { title: company.name, href: route('companies.show', company.id) },
        { title: 'Add Territory', href: '#' },
    ];

    const { data, setData, post, processing, errors } = useForm({
        name: '',
        manufacturer: '',
        website: '',
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        post(route('territories.store', company.id));
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Add Territory" />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex items-center justify-between">
                    <h1 className="text-2xl font-bold">Add Territory</h1>
                    <Link href={route('companies.show', company.id)}>
                        <Button variant="outline">Back to {company.name}</Button>
                    </Link>
                </div>

                <Card className="p-6">
                    <form onSubmit={handleSubmit} className="space-y-6">
                        <div className="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div className="space-y-2">
                                <Label htmlFor="name">Territory Name *</Label>
                                <Input id="name" value={data.name} onChange={(e) => setData('name', e.target.value)} required autoFocus />
                                {errors.name && <p className="text-sm text-red-500">{errors.name}</p>}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="manufacturer">Manufacturer</Label>
                                <Input id="manufacturer" value={data.manufacturer} onChange={(e) => setData('manufacturer', e.target.value)} />
                                {errors.manufacturer && <p className="text-sm text-red-500">{errors.manufacturer}</p>}
                            </div>

                            <div className="space-y-2 md:col-span-2">
                                <Label htmlFor="website">Website</Label>
                                <Input
                                    id="website"
                                    value={data.website}
                                    onChange={(e) => setData('website', e.target.value)}
                                    placeholder="example.com"
                                />
                                {errors.website && <p className="text-sm text-red-500">{errors.website}</p>}
                            </div>
                        </div>

                        <div className="flex justify-end gap-3">
                            <Link href={route('companies.show', company.id)}>
                                <Button variant="outline" type="button">
                                    Cancel
                                </Button>
                            </Link>
                            <Button type="submit" disabled={processing}>
                                Add Territory
                            </Button>
                        </div>
                    </form>
                </Card>
            </div>
        </AppLayout>
    );
}
