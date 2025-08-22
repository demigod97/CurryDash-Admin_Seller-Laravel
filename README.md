# Project Overview: CurryDash

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400"></a></p>

<p align="center">
<a href="https://travis-ci.org/laravel/framework"><img src="https://travis-ci.org/laravel/framework.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Concept

CurryDash is a **multi-vendor food delivery marketplace** in Victoria, Australia, specializing in authentic **Sri Lankan curry pack meals**. Unlike generic food delivery apps, CurryDash combines **subscription meal plans (HelloFresh-style)** with the **marketplace model (UberEats-style)**, but focused on **home-style Sri Lankan curries** prepared by independent home chefs and verified restaurants.

## Key Highlights

* **Niche Focus**: Authentic Sri Lankan and South Asian curry pack meals prepared by home chefs and small restaurants  a category under-served by conventional apps.
* **Dual Model**:

  * **Subscriptions (HelloFresh-inspired)** â†’ Customers subscribe to weekly packs (35 meals, scheduled deliveries in a 35 day window).
  * **Marketplace (UberEats-inspired)** â†’ On-demand browsing and ordering from vendors.
* **Community-Centric**: Formalizes the fragmented social media curry market (currently on Facebook/Gumtree/WhatsApp).
* **Local First**: Launch in Melbourne (Dandenong, Box Hill, CBD hubs) targeting Sri Lankan diaspora and food lovers, with expansion to Sydney/Perth later.
* **Inspiration & UX**: Instagram-like food visuals, reels/stories, and personal chef profiles to enhance discovery and trust.

## Problem Statement

Current home-cooked curry sales in Victoria are:

* **Hard to Discover**  scattered across Facebook groups and word of mouth.
* **Clunky to Order**  manual chats, cash/bank transfers, uncoordinated deliveries.
* **Trust Issues**  hygiene, licensing, and food safety remain unverified.
* **No Reviews**  customers cannot rely on ratings or consistent service.

Result: A **disorganized, unregulated market** where buyers face friction and sellers miss growth opportunities.

## Proposed Solution: CurryDash

A **centralized mobile + web platform** that streamlines discovery, ordering, and fulfillment of curry packs.

* **Easy Discovery**  Search by cuisine, location, spice level, or dietary preference.
* **Seamless Ordering**  In-app cart, secure Stripe payments, scheduled delivery windows.
* **Trust & Verification**  Sellers vetted for food safety, permits, and quality checks.
* **Subscription & Scheduling**  Recurring weekly packs (35 days) with customizable preferences (spice, diet, vendors).
* **Community Features**  Chef profiles, reviews, in-app chat, and social-style Chef Reels for storytelling.
* **Logistics**  Seller self-delivery first; later courier/delivery partnerships.

## Monetization Strategy

* **Commission per Order** (\~10%)  Standard marketplace cut.
* **Delivery & Service Fees**  Transparent customer fees per order.
* **Subscription Memberships**  Paid tiers with free delivery/discount perks.
* **Promoted Listings & Ads**  Vendor boost placements, relevant food brand ads.
* **Cross-Selling Partnerships**  Grocery/kitchenware affiliate opportunities.

## Value Proposition

* **For Customers**: Authentic, homemade Sri Lankan food â†’ convenient, trusted, visually engaging, with flexible subscription plans.
* **For Sellers**: Keep up to 95% of profits, simple order management, verified marketplace, analytics dashboard.
* **For Community**: Economic empowerment of immigrants/home cooks, cultural preservation, food discovery.

## Why It’s Viable

* **Proven Demand**  Active informal market in Victoria.
* **Cultural Niche**  Sri Lankan diaspora + adventurous foodies.
* **Precedents**  Shef (US) and FoodByUs (AU) validate demand.
* **Sustainable Model**  Subscription base ensures recurring revenue, unlike pure on-demand.

**Challenges**: Licensing & compliance under Food Act 1984 (VIC), two-sided liquidity, and logistics scaling  but mitigated via staged rollout, pre-order windows, and vendor-first acquisition.

## Roadmap

1. **Phase 1**  Launch MVP in Melbourne with 10 vendors (subscription + one-off orders).
2. **Phase 2**  Add curated subscription plans, expand to Sydney.
3. **Phase 3**  Partner restaurants & delivery network.
4. **Phase 4**  Introduce community events, influencer marketing, and AI meal planning.

**In essence:** CurryDash is **HelloFresh meets UberEats**  subscription-driven, but focused on authentic Sri Lankan curry packs, delivered with community trust and cultural authenticity.

---

# CurryDash Jira Project Structure and Organization

## Project Overview

CurryDash is a specialized food delivery platform focusing on Sri Lankan curry packs with 6 interconnected components. This document provides an overview of the Jira project structure and organization for the CAD (Admin Dashboard) and CPFP (Food Packages) projects.

### CurryDash Components

1. **CUR** - CurryPackApp - Central Management (Main Project)
2. **CAD** - CurryPackApp - Admin Dashboard
3. **CAR** - CurryPackApp - Seller Dashboard
4. **CCW** - CurryPackApp - Customer Web Portal
5. **CPFP** - CurryPackApp - Food Packages And Combos
6. **PACK** - CurryPackApp - Mobile

## Ticket Hierarchy

We will implement a three-tier hierarchy for better organization:

1. **Epics**: High-level feature areas (e.g., User and Provider Management)
2. **User Stories**: User-centric requirements (e.g., "As an Admin, I want to...")
3. **Functional Tasks**: Implementation details.

---
