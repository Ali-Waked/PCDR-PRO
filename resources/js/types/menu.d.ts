export interface MenuLabel {
    ar?: string | null
    en?: string | null
}

export interface NavigationMenuItem {
    id: number
    key: string
    label: string
    url: string
    external: boolean
    linkType: 'internal' | 'external'
    linkValue: string
    parentId: number | null
    location: 'primary' | 'header_cta' | 'footer'
    style: 'default' | 'sand' | 'outline' | 'teal' | null
    isActive: boolean
    isEnabled: boolean
    openInNewTab: boolean
    sortOrder: number
    children: NavigationMenuItem[]
}

export interface HeaderNavigationItem extends NavigationMenuItem {
    active: boolean
    exactActive: boolean
}

export interface LanguageOption {
    code: 'ar' | 'en'
    label: string
    ariaLabel: string
    lang: string
}
