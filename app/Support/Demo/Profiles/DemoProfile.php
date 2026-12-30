<?php

namespace App\Support\Demo\Profiles;

/**
 * One kind of demo business (plan 06 P1): the fixed lists a demo company is
 * filled with and the sections that fill it. Sections never name a profile;
 * they read these methods, so a new business type is a new profile class,
 * not a copy of a section.
 *
 * Fixed lists, never random: every run and every test sees the same names,
 * and each section finds its own records again by them (idempotency). Names
 * are invented; emails are on example.com; phones are made up.
 *
 * Contract stability: other profiles are built on this interface. Add a
 * method only with a default in AbstractDemoProfile, so existing profiles
 * keep working; put a section's own settings in extras() instead.
 */
interface DemoProfile
{
    /** The --profile value: water, tech, service. */
    public function key(): string;

    /**
     * Local part of the shared demo login (demo@<app host> for water). Each
     * profile has its own login: one login is a member of one company only.
     */
    public function loginName(): string;

    /** Domain of employees' work emails (always under example.com). */
    public function emailDomain(): string;

    /**
     * Sections to run, in order, from DemoPopulator::SECTIONS.
     *
     * @return list<string>
     */
    public function sections(): array;

    /** @return list<array{0: string, 1: string, 2: string}> name, city, phone */
    public function customers(): array;

    /** @return list<array{0: string, 1: string, 2: string}> name, city, phone */
    public function suppliers(): array;

    /**
     * Category may be a path ("Phones / Smartphones"): each part is a
     * sub-category of the one before. Optional [6] barcode, [7] 'serial'
     * for goods tracked by serial number.
     *
     * @return list<array{0: string, 1: string, 2: float, 3: float, 4: float, 5: bool, 6?: string, 7?: string}> name, category, price, cost, opening stock, service
     */
    public function products(): array;

    /** @return list<array{0: string, 1: string, 2: string}> name, job title, department */
    public function employees(): array;

    /** @return list<array{0: string, 1: string, 2: string, 3: int}> registration, name, type, capacity kg */
    public function vehicles(): array;

    /**
     * Purchase orders of the "purchases" section; the newest two stay
     * requests for quotation.
     *
     * @return list<array{0: int, 1: int, 2: float}> supplier index, product index, quantity
     */
    public function purchasePlan(): array;

    /**
     * Quotations of the "sales" section: sent and valid, sent and expired
     * (lost), draft.
     *
     * @return list<array{0: int, 1: float}> product index, quantity
     */
    public function quotations(): array;

    /** @return list<array{0: string, 1: float}> label, amount */
    public function expenses(): array;

    /** @return list<array{title: string, summary: string, folder: string, steps: list<array{0: string, 1: string}>}> */
    public function procedures(): array;

    /**
     * Settings read by one section only (price lists, imports, ...). Each
     * section documents the keys it reads and works without them.
     *
     * @return array<string, mixed>
     */
    public function extras(): array;
}
