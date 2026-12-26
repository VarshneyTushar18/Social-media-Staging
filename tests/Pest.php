<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature');
uses(TestCase::class, RefreshDatabase::class)->in('Unit/AgencyOnboarding');
uses(TestCase::class)->in('Unit/WebsiteBuilder');
uses(TestCase::class)->in('Unit/Tiktok');