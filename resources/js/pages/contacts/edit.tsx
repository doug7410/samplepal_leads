import { NotesField } from '@/components/notes-field';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

interface Territory {
    id: number;
    name: string;
}

interface Office {
    id: number;
    name: string | null;
    territory_id: number;
    territory?: Territory;
}

interface Contact {
    id: number;
    office_id: number;
    first_name: string;
    last_name: string;
    email: string | null;
    phone: string | null;
    job_title: string | null;
    job_title_category: 'Principal' | 'Sales' | 'Operations' | 'Project Manager' | 'Other' | null;
    has_been_contacted: boolean;
    notes: string | null;
    office: Office;
}

interface ContactEditProps {
    contact: Contact;
    offices: Office[];
    errors?: Record<string, string>;
}

export default function ContactEdit({ contact, offices, errors = {} }: ContactEditProps) {
    const [formData, setFormData] = useState({
        office_id: contact.office_id,
        first_name: contact.first_name,
        last_name: contact.last_name,
        email: contact.email || '',
        phone: contact.phone || '',
        job_title: contact.job_title || '',
        job_title_category: contact.job_title_category || '',
        categorization_approved: contact.categorization_approved,
        has_been_contacted: contact.has_been_contacted,
        notes: contact.notes || '',
        categorization_reasoning: '',
    });

    const [isSubmitting, setIsSubmitting] = useState(false);

    const handleInputChange = (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
        const { name, value } = e.target;
        setFormData((prev) => ({
            ...prev,
            [name]: value,
        }));
    };

    const handleCheckboxChange = (checked: boolean) => {
        setFormData((prev) => ({
            ...prev,
            has_been_contacted: checked,
        }));
    };

    const handleOfficeChange = (value: string) => {
        setFormData((prev) => ({
            ...prev,
            office_id: parseInt(value, 10),
        }));
    };

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        setIsSubmitting(true);

        router.put(route('contacts.update', contact.id), formData, {
            onFinish: () => setIsSubmitting(false),
        });
    };

    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: 'Dashboard',
            href: '/dashboard',
        },
        {
            title: 'Contacts',
            href: '/contacts',
        },
        {
            title: `${contact.first_name} ${contact.last_name}`,
            href: '#',
        },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Edit ${contact.first_name} ${contact.last_name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex items-center justify-between">
                    <h1 className="text-2xl font-bold">Edit Contact</h1>
                    <Link href={route('contacts.index')}>
                        <Button variant="outline">Back to Contacts</Button>
                    </Link>
                </div>

                <Card className="p-6">
                    <form onSubmit={handleSubmit} className="space-y-6">
                        <div className="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div className="space-y-2 md:col-span-2">
                                <Label htmlFor="office_id">Office</Label>
                                <Select value={formData.office_id.toString()} onValueChange={handleOfficeChange}>
                                    <SelectTrigger id="office_id">
                                        <SelectValue placeholder="Select office" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {offices.map((office) => (
                                            <SelectItem key={office.id} value={office.id.toString()}>
                                                {office.name || office.territory?.name || `Office #${office.id}`}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {errors.office_id && <p className="text-sm text-red-500">{errors.office_id}</p>}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="first_name">First Name</Label>
                                <Input
                                    id="first_name"
                                    name="first_name"
                                    value={formData.first_name}
                                    onChange={handleInputChange}
                                    required
                                    autoFocus
                                />
                                {errors.first_name && <p className="text-sm text-red-500">{errors.first_name}</p>}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="last_name">Last Name</Label>
                                <Input id="last_name" name="last_name" value={formData.last_name} onChange={handleInputChange} required />
                                {errors.last_name && <p className="text-sm text-red-500">{errors.last_name}</p>}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="email">Email</Label>
                                <Input id="email" name="email" type="email" value={formData.email} onChange={handleInputChange} />
                                {errors.email && <p className="text-sm text-red-500">{errors.email}</p>}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="phone">Phone</Label>
                                <Input id="phone" name="phone" value={formData.phone} onChange={handleInputChange} />
                                {errors.phone && <p className="text-sm text-red-500">{errors.phone}</p>}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="job_title">Job Title</Label>
                                <Input id="job_title" name="job_title" value={formData.job_title} onChange={handleInputChange} />
                                {errors.job_title && <p className="text-sm text-red-500">{errors.job_title}</p>}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="job_title_category">Job Category</Label>
                                <Select
                                    value={formData.job_title_category || 'none'}
                                    onValueChange={(value) => setFormData((prev) => ({ ...prev, job_title_category: value === 'none' ? '' : value }))}
                                >
                                    <SelectTrigger id="job_title_category">
                                        <SelectValue placeholder="Select category" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">None</SelectItem>
                                        <SelectItem value="Principal">Principal</SelectItem>
                                        <SelectItem value="Sales">Sales</SelectItem>
                                        <SelectItem value="Operations">Operations</SelectItem>
                                        <SelectItem value="Quotations">Quotations</SelectItem>
                                        <SelectItem value="Project Manager">Project Manager</SelectItem>
                                        <SelectItem value="Other">Other</SelectItem>
                                    </SelectContent>
                                </Select>
                                {errors.job_title_category && <p className="text-sm text-red-500">{errors.job_title_category}</p>}
                            </div>

                            {formData.job_title_category !== (contact.job_title_category || '') && (
                                <div className="space-y-2 md:col-span-2">
                                    <Label htmlFor="categorization_reasoning">Reason for Category Change</Label>
                                    <Input
                                        id="categorization_reasoning"
                                        name="categorization_reasoning"
                                        value={formData.categorization_reasoning}
                                        onChange={handleInputChange}
                                        placeholder="Why is this the correct category?"
                                    />
                                </div>
                            )}

                            <div className="flex items-center space-x-2 md:col-span-2">
                                <Checkbox
                                    id="categorization_approved"
                                    checked={formData.categorization_approved}
                                    onCheckedChange={(checked: boolean) => setFormData((prev) => ({ ...prev, categorization_approved: checked }))}
                                />
                                <Label htmlFor="categorization_approved" className="cursor-pointer">
                                    Categorization approved
                                </Label>
                            </div>

                            <div className="md:col-span-2">
                                <NotesField
                                    initialValue={formData.notes}
                                    onValueChange={(value) => {
                                        setFormData((prev) => ({
                                            ...prev,
                                            notes: value,
                                        }));
                                    }}
                                    error={errors.notes}
                                    placeholder="Add any notes about this contact here..."
                                    rows={6}
                                />
                            </div>

                            <div className="flex items-center space-x-2 md:col-span-2">
                                <Checkbox id="has_been_contacted" checked={formData.has_been_contacted} onCheckedChange={handleCheckboxChange} />
                                <Label htmlFor="has_been_contacted" className="cursor-pointer">
                                    Has been contacted
                                </Label>
                                {errors.has_been_contacted && <p className="text-sm text-red-500">{errors.has_been_contacted}</p>}
                            </div>
                        </div>

                        <div className="flex justify-end gap-3">
                            <Link href={route('contacts.index')}>
                                <Button variant="outline" type="button">
                                    Cancel
                                </Button>
                            </Link>
                            <Button type="submit" disabled={isSubmitting}>
                                Save Changes
                            </Button>
                        </div>
                    </form>
                </Card>
            </div>
        </AppLayout>
    );
}
