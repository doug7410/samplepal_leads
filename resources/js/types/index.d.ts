import type { DealStatus } from '@/constants/deal-status';
import { LucideIcon } from 'lucide-react';
import type { Config } from 'ziggy-js';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    ziggy: Config & { location: string };
    sidebarOpen: boolean;
    [key: string]: unknown;
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown; // This allows for additional properties...
}

export interface Company {
    id: number;
    name: string;
    territories_count?: number;
    contacts_count?: number;
    deleted_at: string | null;
}

export interface Territory {
    id: number;
    company_id: number;
    name: string;
    manufacturer: string | null;
    website: string | null;
    offices_count?: number;
    contacts_count?: number;
    deleted_at: string | null;
    company?: Company;
    offices?: Office[];
}

export interface Office {
    id: number;
    territory_id: number;
    name: string | null;
    phone: string | null;
    address_line_1: string | null;
    address_line_2: string | null;
    city_or_region: string | null;
    state: string | null;
    zip_code: string | null;
    country: string | null;
    email: string | null;
    contacts_count?: number;
    deleted_at: string | null;
    territory?: Territory;
}

export interface Contact {
    id: number;
    office_id: number;
    first_name: string;
    last_name: string;
    email: string | null;
    cell_phone: string | null;
    office_phone: string | null;
    job_title: string | null;
    job_title_category: 'Principal' | 'Sales' | 'Operations' | 'Quotations' | 'Project Manager' | 'Other' | null;
    categorization_approved: boolean;
    is_champion: boolean;
    has_been_contacted: boolean;
    has_unsubscribed: boolean;
    deal_status: DealStatus;
    notes: string | null;
    relevance_score: number | null;
    created_at: string;
    updated_at: string;
    office: Office;
    latest_categorization?: ContactCategorization;
    categorizations?: ContactCategorization[];
    latest_champion_assessment?: ChampionAssessment;
}

export interface ChampionAssessment {
    id: number;
    contact_id: number;
    is_champion: boolean;
    source: 'ai' | 'human';
    reasoning: string | null;
    created_at: string;
    updated_at: string;
}

export interface ContactCategorization {
    id: number;
    contact_id: number;
    source: 'ai' | 'human' | 'system';
    old_category: string | null;
    new_category: string | null;
    reasoning: string | null;
    created_at: string;
    updated_at: string;
}

export interface Campaign {
    id: number;
    name: string;
    description: string | null;
    subject: string;
    content: string;
    from_email: string;
    from_name: string | null;
    reply_to: string | null;
    status: 'draft' | 'scheduled' | 'in_progress' | 'completed' | 'paused' | 'failed';
    type: 'contact' | 'company';
    scheduled_at: string | null;
    completed_at: string | null;
    user_id: number;
    filter_criteria: any | null;
    created_at: string;
    updated_at: string;
    user: User;
    campaign_contacts?: CampaignContact[];
    territories?: Territory[];
    segments?: CampaignSegment[];
}

export interface CampaignSegment {
    id: number;
    campaign_id: number;
    name: string;
    position: number;
    subject: string | null;
    content: string | null;
    status: 'draft' | 'in_progress' | 'completed' | 'failed';
    sent_at: string | null;
    completed_at: string | null;
    created_at: string;
    updated_at: string;
}

export interface SegmentStatistics {
    total: number;
    statuses: Record<string, number>;
    rates: {
        delivery: number;
        click: number;
    };
}

export interface CampaignContact {
    id: number;
    campaign_id: number;
    contact_id: number;
    campaign_segment_id: number | null;
    status: 'pending' | 'processing' | 'sent' | 'delivered' | 'opened' | 'clicked' | 'responded' | 'bounced' | 'failed' | 'demo_scheduled';
    message_id: string | null;
    sent_at: string | null;
    delivered_at: string | null;
    opened_at: string | null;
    clicked_at: string | null;
    responded_at: string | null;
    failed_at: string | null;
    failure_reason: string | null;
    created_at: string;
    updated_at: string;
    contact: Contact;
}

export interface EmailEvent {
    id: number;
    campaign_id: number;
    contact_id: number;
    message_id: string | null;
    event_type: string;
    event_time: string;
    event_data: any | null;
    ip_address: string | null;
    user_agent: string | null;
    created_at: string;
    updated_at: string;
}

export interface Sequence {
    id: number;
    name: string;
    description: string | null;
    user_id: number;
    status: 'draft' | 'active' | 'paused';
    entry_filter: any | null;
    created_at: string;
    updated_at: string;
    steps?: SequenceStep[];
    sequence_contacts?: SequenceContact[];
    stats?: SequenceStats;
}

export interface SequenceStep {
    id: number;
    sequence_id: number;
    step_order: number;
    name: string;
    subject: string;
    content: string;
    delay_days: number;
    send_time: string | null;
    created_at: string;
    updated_at: string;
}

export interface SequenceContact {
    id: number;
    sequence_id: number;
    contact_id: number;
    current_step: number;
    status: 'active' | 'completed' | 'exited';
    next_send_at: string | null;
    entered_at: string | null;
    exited_at: string | null;
    exit_reason: string | null;
    created_at: string;
    updated_at: string;
    contact?: Contact;
}

export interface SequenceStats {
    total_enrolled: number;
    active: number;
    completed: number;
    exited: number;
    exit_reasons: Record<string, number>;
    step_stats: Record<
        number,
        {
            name: string;
            sent: number;
            delivered: number;
            opened: number;
            clicked: number;
            bounced: number;
            failed: number;
        }
    >;
}
