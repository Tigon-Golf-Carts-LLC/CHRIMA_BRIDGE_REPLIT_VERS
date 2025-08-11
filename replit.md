# Overview

TIGON DMS Bridge is a comprehensive, single-file WordPress plugin designed to integrate vehicle inventory management with WooCommerce stores through the DMS Bridge API. The plugin enables automotive dealerships and vehicle rental companies to automatically sync their vehicle inventory from external DMS (Dealer Management System) sources into their WordPress/WooCommerce website. It provides real-time inventory updates, location-aware management for multi-location businesses, comprehensive vehicle data import capabilities with background processing, dynamic add-on forms management, testimonials management system with customer reviews and ratings, advanced category mapping with hierarchical support and auto-creation, and enhanced attributes handling with global taxonomy integration - all contained within a single, lightweight plugin file for maximum portability and ease of installation.

# User Preferences

Preferred communication style: Simple, everyday language.
Plugin naming preference: TIGON-DMS-BRIDGE (all components consolidated into single file).

# System Architecture

## WordPress Plugin Architecture
The plugin follows WordPress plugin standards with a modular structure separating admin functionality from core logic. The architecture includes dedicated admin assets (JavaScript and CSS) for the dashboard interface, suggesting a separation of concerns between frontend presentation and backend processing.

## Background Processing System
The plugin implements background job processing to handle heavy import operations without affecting website performance. This design choice prevents timeouts and ensures the WordPress admin interface remains responsive during large-scale vehicle imports.

## API Integration Layer
A dedicated API integration layer handles communication with the DMS Bridge API, providing abstraction between the WordPress environment and external vehicle data sources. This includes connection testing, error handling, and data transformation capabilities.

## Location-Aware Data Management
The system implements location-based inventory management, allowing multi-location dealerships to manage inventory across different physical locations. This suggests a hierarchical data structure that maps vehicles to specific dealership locations.

## WooCommerce Integration
Direct integration with WooCommerce product management, automatically creating and updating product entries based on vehicle data. The plugin handles product add-ons, vehicle specifications as dynamic WooCommerce product attributes, customer testimonials with rating systems, and advanced category mapping with hierarchical structures.

## Testimonials Management System
Comprehensive customer review and testimonial management with custom post type registration, star rating system, verified purchase indicators, AJAX-powered load more functionality, shortcode support for flexible display, and automatic import from DMS Bridge API sources.

## Advanced Category Mapping
Enhanced category management with hierarchical support, automatic parent-child relationship creation, API-to-WooCommerce category mapping interface, auto-creation of missing categories, and support for complex category structures like "Vehicles > Golf Carts > Electric".

## Enhanced Attributes Handling
Advanced product attributes management with global taxonomy integration, automatic attribute creation, proper WooCommerce attribute formatting (pa_attribute_name), support for multiple attribute values, and seamless integration with existing WooCommerce attribute systems.

## Error Handling and Logging
Comprehensive error handling with detailed logging capabilities ensures system reliability and provides debugging information for import operations and API communications.

# External Dependencies

## Core Dependencies
- **WordPress 6.0+**: Core content management system
- **WooCommerce**: E-commerce functionality for product management
- **PHP 8.0+**: Runtime environment with modern PHP features

## External APIs
- **DMS Bridge API**: Primary integration for vehicle inventory data retrieval and management

## Frontend Technologies
- **jQuery**: JavaScript framework for admin interface interactions
- **CSS Grid**: Modern layout system for responsive admin dashboard

## WordPress-Specific Integrations
- **WordPress REST API**: For AJAX operations and background processing
- **WordPress Cron**: For scheduled tasks and background job processing
- **WordPress Options API**: For configuration storage and settings management