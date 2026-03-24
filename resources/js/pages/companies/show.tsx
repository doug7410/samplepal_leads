import { ColumnToggle } from '@/components/column-toggle';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { dealStatusBadgeColors, dealStatusIcons } from '@/constants/deal-status';
import { useColumnVisibility } from '@/hooks/use-column-visibility';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type Company, type Contact, type Office, type Territory } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, ArrowUpDown, Check, Edit, Plus, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';

const categoryColors: Record<string, string> = {
    Principal: 'bg-blue-100 text-blue-800 dark:bg-blue-800/30 dark:text-blue-400',
    Sales: 'bg-green-100 text-green-800 dark:bg-green-800/30 dark:text-green-400',
    Operations: 'bg-amber-100 text-amber-800 dark:bg-amber-800/30 dark:text-amber-400',
    Quotations: 'bg-orange-100 text-orange-800 dark:bg-orange-800/30 dark:text-orange-400',
    'Project Manager': 'bg-purple-100 text-purple-800 dark:bg-purple-800/30 dark:text-purple-400',
    Other: 'bg-neutral-100 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300',
};

function CategoryCell({ contact }: { contact: Contact }) {
    const [editing, setEditing] = useState(false);

    if (editing) {
        return (
            <Select
                value={contact.job_title_category || 'none'}
                onValueChange={(value) => {
                    router.patch(
                        route('contacts.update-category', { id: contact.id }),
                        { job_title_category: value === 'none' ? null : value },
                        { preserveScroll: true },
                    );
                    setEditing(false);
                }}
                onOpenChange={(open) => {
                    if (!open) setEditing(false);
                }}
                defaultOpen
            >
                <SelectTrigger className="h-7 w-[140px] text-xs">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="none">—</SelectItem>
                    <SelectItem value="Principal">Principal</SelectItem>
                    <SelectItem value="Sales">Sales</SelectItem>
                    <SelectItem value="Operations">Operations</SelectItem>
                    <SelectItem value="Quotations">Quotations</SelectItem>
                    <SelectItem value="Project Manager">Project Manager</SelectItem>
                    <SelectItem value="Other">Other</SelectItem>
                </SelectContent>
            </Select>
        );
    }

    return (
        <button onClick={() => setEditing(true)} className="cursor-pointer">
            {contact.job_title_category ? (
                <Badge className={categoryColors[contact.job_title_category] || categoryColors.Other}>
                    {contact.job_title_category}
                </Badge>
            ) : (
                <span className="text-neutral-400 hover:text-neutral-600">—</span>
            )}
        </button>
    );
}

function EditableReasonCell({ value, routeName, contactId }: { value: string | null; routeName: string; contactId: number }) {
    const [editing, setEditing] = useState(false);
    const [text, setText] = useState(value || '');

    if (editing) {
        return (
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    if (text.trim() && text.trim() !== (value || '')) {
                        router.patch(route(routeName, { id: contactId }), { reasoning: text.trim() }, { preserveScroll: true });
                    }
                    setEditing(false);
                }}
            >
                <Input
                    value={text}
                    onChange={(e) => setText(e.target.value)}
                    onBlur={() => {
                        if (text.trim() && text.trim() !== (value || '')) {
                            router.patch(route(routeName, { id: contactId }), { reasoning: text.trim() }, { preserveScroll: true });
                        }
                        setEditing(false);
                    }}
                    onKeyDown={(e) => {
                        if (e.key === 'Escape') {
                            setText(value || '');
                            setEditing(false);
                        }
                    }}
                    className="h-7 min-w-[200px] text-xs"
                    autoFocus
                />
            </form>
        );
    }

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <button onClick={() => setEditing(true)} className="cursor-pointer text-left">
                    {value ? (
                        <span className="line-clamp-2">{value}</span>
                    ) : (
                        <span className="text-neutral-400 hover:text-neutral-600">-</span>
                    )}
                </button>
            </TooltipTrigger>
            {value && <TooltipContent side="bottom" className="max-w-sm">{value}</TooltipContent>}
        </Tooltip>
    );
}

function SortIcon({ columnKey, sortKey, sortDir }: { columnKey: string; sortKey: string | null; sortDir: 'asc' | 'desc' }) {
    if (sortKey !== columnKey) return <ArrowUpDown size={14} className="text-neutral-300" />;
    return sortDir === 'asc' ? <ArrowUp size={14} /> : <ArrowDown size={14} />;
}

interface CompanyShowProps {
    company: Company;
    territories: (Territory & { offices: (Office & { contacts_count: number })[] })[];
    contacts: Contact[];
}

export default function CompanyShow({ company, territories, contacts }: CompanyShowProps) {
    const [sortKey, setSortKey] = useState<string | null>('name');
    const [sortDir, setSortDir] = useState<'asc' | 'desc'>('asc');

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Companies', href: '/companies' },
        { title: company.name, href: '#' },
    ];

    function toggleSort(key: string) {
        if (sortKey === key) {
            setSortDir(sortDir === 'asc' ? 'desc' : 'asc');
        } else {
            setSortKey(key);
            setSortDir('asc');
        }
    }

    const sortedContacts = useMemo(() => {
        if (!sortKey) return contacts;

        return [...contacts].sort((a, b) => {
            let aVal: string = '';
            let bVal: string = '';

            switch (sortKey) {
                case 'name':
                    aVal = `${a.last_name || ''} ${a.first_name || ''}`.toLowerCase();
                    bVal = `${b.last_name || ''} ${b.first_name || ''}`.toLowerCase();
                    break;
                case 'email':
                    aVal = (a.email || '').toLowerCase();
                    bVal = (b.email || '').toLowerCase();
                    break;
                case 'phone':
                    aVal = (a.cell_phone || '').toLowerCase();
                    bVal = (b.cell_phone || '').toLowerCase();
                    break;
                case 'job_title':
                    aVal = (a.job_title || '').toLowerCase();
                    bVal = (b.job_title || '').toLowerCase();
                    break;
                case 'category':
                    aVal = (a.job_title_category || 'zzz').toLowerCase();
                    bVal = (b.job_title_category || 'zzz').toLowerCase();
                    break;
                case 'reason':
                    aVal = (a.latest_categorization?.reasoning || '').toLowerCase();
                    bVal = (b.latest_categorization?.reasoning || '').toLowerCase();
                    break;
                case 'approved':
                    aVal = a.categorization_approved ? 'a' : 'z';
                    bVal = b.categorization_approved ? 'a' : 'z';
                    break;
                case 'champion':
                    aVal = a.is_champion ? 'a' : 'z';
                    bVal = b.is_champion ? 'a' : 'z';
                    break;
                case 'champion_reason':
                    aVal = (a.latest_champion_assessment?.reasoning || '').toLowerCase();
                    bVal = (b.latest_champion_assessment?.reasoning || '').toLowerCase();
                    break;
                case 'office':
                    aVal = (a.office?.territory?.name || '').toLowerCase();
                    bVal = (b.office?.territory?.name || '').toLowerCase();
                    break;
                case 'deal_status':
                    aVal = a.deal_status;
                    bVal = b.deal_status;
                    break;
            }

            if (aVal < bVal) return sortDir === 'asc' ? -1 : 1;
            if (aVal > bVal) return sortDir === 'asc' ? 1 : -1;
            return 0;
        });
    }, [contacts, sortKey, sortDir]);

    const toggleableColumns = useMemo(
        () => [
            { key: 'name', label: 'Name' },
            { key: 'email', label: 'Email' },
            { key: 'phone', label: 'Phone' },
            { key: 'job_title', label: 'Job Title' },
            { key: 'category', label: 'Category' },
            { key: 'reason', label: 'Categorization Reason' },
            { key: 'champion', label: 'Champion' },
            { key: 'champion_reason', label: 'Champion Reason', defaultVisible: false },
            { key: 'approved', label: 'Approved' },
            { key: 'office', label: 'Office' },
            { key: 'deal_status', label: 'Deal Status' },
        ],
        [],
    );

    const {
        visibleKeys,
        isVisible,
        toggle,
        columns: columnDefs,
    } = useColumnVisibility({
        storageKey: 'company-show-columns',
        columns: toggleableColumns,
    });

    const visibleColumnCount = useMemo(() => columnDefs.filter((c) => isVisible(c.key)).length, [columnDefs, isVisible]);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={company.name} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex items-center justify-between">
                    <h1 className="text-2xl font-bold">{company.name}</h1>
                    <Button variant="outline" asChild>
                        <Link href={route('companies.index')}>Back to Companies</Link>
                    </Button>
                </div>

                {territories.map((territory) => (
                    <Card key={territory.id} className="overflow-hidden">
                        <div className="flex items-center justify-between border-b px-4 py-3">
                            <div>
                                <h2 className="text-lg font-semibold">{territory.name}</h2>
                                {territory.manufacturer && (
                                    <p className="text-sm text-neutral-500">{territory.manufacturer}</p>
                                )}
                            </div>
                            <div className="flex items-center gap-2">
                                <Button size="sm" variant="outline" asChild>
                                    <Link href={route('offices.create', territory.id)}>
                                        <Plus size={16} />
                                        <span>Add Office</span>
                                    </Link>
                                </Button>
                                {!territory.deleted_at && (
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        className="text-red-600 hover:text-red-700"
                                        onClick={() => {
                                            if (confirm(`Delete territory "${territory.name}"?`)) {
                                                router.delete(route('territories.destroy', { territory: territory.id }));
                                            }
                                        }}
                                    >
                                        <Trash2 size={16} />
                                    </Button>
                                )}
                            </div>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="w-full">
                                <thead>
                                    <tr className="border-b bg-neutral-50 text-left text-sm font-medium text-neutral-500 dark:border-neutral-700 dark:bg-neutral-800">
                                        <th className="px-4 py-3">Office</th>
                                        <th className="px-4 py-3">City</th>
                                        <th className="px-4 py-3">State</th>
                                        <th className="px-4 py-3">Phone</th>
                                        <th className="px-4 py-3 text-center">Contacts</th>
                                        <th className="px-4 py-3">Actions</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-neutral-200 dark:divide-neutral-700">
                                    {territory.offices.map((office) => (
                                        <tr key={office.id} className="hover:bg-neutral-100 dark:hover:bg-neutral-800">
                                            <td className="px-4 py-3 text-sm font-medium whitespace-nowrap">
                                                {office.name || territory.name}
                                            </td>
                                            <td className="px-4 py-3 text-sm whitespace-nowrap">{office.city_or_region || '-'}</td>
                                            <td className="px-4 py-3 text-sm whitespace-nowrap">{office.state || '-'}</td>
                                            <td className="px-4 py-3 text-sm whitespace-nowrap">{office.phone || '-'}</td>
                                            <td className="px-4 py-3 text-center text-sm whitespace-nowrap">{office.contacts_count || 0}</td>
                                            <td className="px-4 py-3 whitespace-nowrap">
                                                <div className="flex items-center gap-1">
                                                    <Button size="sm" variant="ghost" asChild>
                                                        <Link href={route('contacts.create', office.id)}>
                                                            <Plus size={16} />
                                                        </Link>
                                                    </Button>
                                                    {!office.deleted_at && (
                                                        <Button
                                                            size="sm"
                                                            variant="ghost"
                                                            className="text-red-600 hover:text-red-700"
                                                            onClick={() => {
                                                                if (confirm('Delete this office?')) {
                                                                    router.delete(route('offices.destroy', { office: office.id }));
                                                                }
                                                            }}
                                                        >
                                                            <Trash2 size={16} />
                                                        </Button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                    {territory.offices.length === 0 && (
                                        <tr>
                                            <td colSpan={6} className="px-4 py-6 text-center text-neutral-500">
                                                No offices yet
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </Card>
                ))}

                {territories.length === 0 && (
                    <Card className="p-6 text-center text-neutral-500">
                        No territories found.{' '}
                        <Link href={route('territories.create', company.id)} className="text-blue-600 hover:underline">
                            Add one
                        </Link>
                    </Card>
                )}

                <div className="flex items-center justify-between">
                    <Button size="sm" asChild>
                        <Link href={route('territories.create', company.id)}>
                            <Plus size={16} />
                            <span>Add Territory</span>
                        </Link>
                    </Button>
                </div>

                <Card className="overflow-hidden">
                    <div className="flex items-center justify-between border-b px-4 py-3">
                        <h2 className="text-lg font-semibold">
                            Contacts{' '}
                            <span className="text-sm font-normal text-neutral-500">({contacts.length})</span>
                        </h2>
                        <ColumnToggle columns={columnDefs} visibleKeys={visibleKeys} onToggle={toggle} />
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full">
                            <thead>
                                <tr className="border-b bg-neutral-50 text-left text-sm font-medium text-neutral-500 dark:border-neutral-700 dark:bg-neutral-800">
                                    {columnDefs.filter((col) => isVisible(col.key)).map((col) => (
                                        <th
                                            key={col.key}
                                            className="cursor-pointer px-4 py-3 select-none hover:text-neutral-700 dark:hover:text-neutral-300"
                                            onClick={() => toggleSort(col.key)}
                                        >
                                            <span className="inline-flex items-center gap-1">
                                                {col.label}
                                                <SortIcon columnKey={col.key} sortKey={sortKey} sortDir={sortDir} />
                                            </span>
                                        </th>
                                    ))}
                                    <th className="px-4 py-3">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-neutral-200 dark:divide-neutral-700">
                                {sortedContacts.map((contact) => (
                                    <tr key={contact.id} className="hover:bg-neutral-100 dark:hover:bg-neutral-800">
                                        {isVisible('name') && (
                                            <td className="px-4 py-3 text-sm font-medium whitespace-nowrap">
                                                {contact.first_name} {contact.last_name}
                                            </td>
                                        )}
                                        {isVisible('email') && (
                                            <td className="px-4 py-3 text-sm whitespace-nowrap">
                                                {contact.email ? (
                                                    <a href={`mailto:${contact.email}`} className="text-blue-600 hover:underline dark:text-blue-400">
                                                        {contact.email}
                                                    </a>
                                                ) : (
                                                    '-'
                                                )}
                                            </td>
                                        )}
                                        {isVisible('phone') && (
                                            <td className="px-4 py-3 text-sm whitespace-nowrap">{contact.cell_phone || '-'}</td>
                                        )}
                                        {isVisible('job_title') && (
                                            <td className="px-4 py-3 text-sm whitespace-nowrap">{contact.job_title || '-'}</td>
                                        )}
                                        {isVisible('category') && (
                                            <td className="px-4 py-3 text-sm whitespace-nowrap">
                                                <CategoryCell contact={contact} />
                                            </td>
                                        )}
                                        {isVisible('reason') && (
                                            <td className="max-w-xs px-4 py-3 text-sm">
                                                <EditableReasonCell
                                                    value={contact.latest_categorization?.reasoning || null}
                                                    routeName="contacts.update-categorization-reason"
                                                    contactId={contact.id}
                                                />
                                            </td>
                                        )}
                                        {isVisible('champion') && (
                                            <td className="px-4 py-3 text-center text-sm whitespace-nowrap">
                                                <button
                                                    onClick={() =>
                                                        router.post(route('contacts.toggle-champion', { id: contact.id }), {}, { preserveScroll: true })
                                                    }
                                                    className="cursor-pointer"
                                                >
                                                    {contact.is_champion ? (
                                                        <Badge className="bg-yellow-100 text-yellow-800 hover:bg-neutral-100 hover:text-neutral-600 dark:bg-yellow-800/30 dark:text-yellow-400">
                                                            Champion
                                                        </Badge>
                                                    ) : (
                                                        <span className="text-neutral-300 hover:text-yellow-600">-</span>
                                                    )}
                                                </button>
                                            </td>
                                        )}
                                        {isVisible('champion_reason') && (
                                            <td className="max-w-xs px-4 py-3 text-sm">
                                                <EditableReasonCell
                                                    value={contact.latest_champion_assessment?.reasoning || null}
                                                    routeName="contacts.update-champion-reason"
                                                    contactId={contact.id}
                                                />
                                            </td>
                                        )}
                                        {isVisible('approved') && (
                                            <td className="px-4 py-3 text-center text-sm whitespace-nowrap">
                                                <button
                                                    onClick={() =>
                                                        router.post(route('contacts.toggle-approval', { id: contact.id }), {}, { preserveScroll: true })
                                                    }
                                                    className="cursor-pointer"
                                                >
                                                    {contact.categorization_approved ? (
                                                        <Badge className="bg-green-100 text-green-800 hover:bg-red-100 hover:text-red-800 dark:bg-green-800/30 dark:text-green-400">
                                                            <Check size={12} className="mr-1" />
                                                            Approved
                                                        </Badge>
                                                    ) : (
                                                        <Badge className="bg-red-100 text-red-800 hover:bg-green-100 hover:text-green-800 dark:bg-red-800/30 dark:text-red-400">
                                                            Pending
                                                        </Badge>
                                                    )}
                                                </button>
                                            </td>
                                        )}
                                        {isVisible('office') && (
                                            <td className="px-4 py-3 text-sm whitespace-nowrap">
                                                {contact.office?.name || contact.office?.territory?.name || '-'}
                                            </td>
                                        )}
                                        {isVisible('deal_status') && (
                                            <td className="px-4 py-3 text-sm whitespace-nowrap">
                                                {(() => {
                                                    const Icon = dealStatusIcons[contact.deal_status];
                                                    return (
                                                        <Badge className={dealStatusBadgeColors[contact.deal_status]}>
                                                            {Icon && <Icon size={12} className="mr-1" />}
                                                            <span className="capitalize">{contact.deal_status.replace('_', ' ')}</span>
                                                        </Badge>
                                                    );
                                                })()}
                                            </td>
                                        )}
                                        <td className="px-4 py-3 text-sm whitespace-nowrap">
                                            <div className="flex items-center gap-1">
                                                <Link href={route('contacts.edit', { id: contact.id })}>
                                                    <Button size="sm" variant="ghost" className="flex items-center gap-1">
                                                        <Edit size={16} />
                                                        <span>Edit</span>
                                                    </Button>
                                                </Link>
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    className="text-red-600 hover:text-red-700"
                                                    onClick={() => {
                                                        if (confirm(`Delete ${contact.first_name} ${contact.last_name}?`)) {
                                                            router.delete(route('contacts.destroy', { id: contact.id }));
                                                        }
                                                    }}
                                                >
                                                    <Trash2 size={16} />
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}

                                {contacts.length === 0 && (
                                    <tr>
                                        <td colSpan={visibleColumnCount + 1} className="px-4 py-6 text-center text-neutral-500">
                                            No contacts found
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>
        </AppLayout>
    );
}
