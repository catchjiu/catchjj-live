<?php
/**
 * Shared role helpers for member-like vs countable member roles.
 *
 * - member-like: same dashboard and booking experience as members
 * - countable: included in member headcount / analytics
 */

function role_helpers_member_like_roles(): array
{
    return ['member', 'tainan'];
}

function is_member_like_role(?string $role): bool
{
    return in_array(strtolower(trim((string) $role)), role_helpers_member_like_roles(), true);
}

function is_countable_member_role(?string $role): bool
{
    return strtolower(trim((string) $role)) === 'member';
}

function is_affiliate_member(?string $role, $affiliate_flag = 0): bool
{
    return strtolower(trim((string) $role)) === 'tainan' || (int) $affiliate_flag > 0;
}

function member_like_roles_sql_in(): string
{
    return "'" . implode("', '", role_helpers_member_like_roles()) . "'";
}

function sql_exclude_tainan_role(string $alias = 'u'): string
{
    return "{$alias}.role != 'tainan'";
}
