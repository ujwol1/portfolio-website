import math
from pydantic import BaseModel, Field


class ConcreteInput(BaseModel):
    length_m: float = Field(..., gt=0, le=500)
    width_m: float = Field(..., gt=0, le=500)
    depth_m: float = Field(..., gt=0, le=50)
    cement_ratio: float = Field(1.0, gt=0, le=10)
    sand_ratio: float = Field(1.5, gt=0, le=20)
    agg_ratio: float = Field(3.0, gt=0, le=20)
    cement_rate: float = Field(750.0, ge=0, le=200000)
    sand_rate: float = Field(3200.0, ge=0, le=1000000)
    agg_rate: float = Field(3600.0, ge=0, le=1000000)


class RebarInput(BaseModel):
    diameter_mm: float = Field(..., gt=0, le=60)
    length_m: float = Field(..., gt=0, le=200)
    quantity: int = Field(..., gt=0, le=100000)
    rate_per_kg: float = Field(105.0, ge=0, le=50000)


class LandInput(BaseModel):
    system: str = Field(..., pattern="^(ropani|bigha|sqft|sqm)$")
    ropani: float = Field(0.0, ge=0, le=100000)
    aana: float = Field(0.0, ge=0, le=100000)
    paisa: float = Field(0.0, ge=0, le=100000)
    daam: float = Field(0.0, ge=0, le=100000)
    bigha: float = Field(0.0, ge=0, le=100000)
    kattha: float = Field(0.0, ge=0, le=100000)
    dhur: float = Field(0.0, ge=0, le=100000)
    value: float = Field(0.0, ge=0, le=1e8)


class TaxFreelanceInput(BaseModel):
    annual_gross_npr: float = Field(..., ge=0, le=1e9)
    ssf_or_retirement_npr: float = Field(0.0, ge=0, le=500000)
    uses_ssf: bool = False
    target_monthly_usd: float = Field(1000.0, ge=0, le=1000000)
    billable_hours_month: float = Field(120.0, gt=0, le=400)
    platform_fee_pct: float = Field(10.0, ge=0, le=50)


def calc_concrete(data: ConcreteInput) -> dict:
    wet_m3 = data.length_m * data.width_m * data.depth_m
    dry_m3 = wet_m3 * 1.54
    parts = data.cement_ratio + data.sand_ratio + data.agg_ratio
    cement_bags = math.ceil((dry_m3 * (data.cement_ratio / parts)) / 0.0347)
    sand_m3 = dry_m3 * (data.sand_ratio / parts)
    agg_m3 = dry_m3 * (data.agg_ratio / parts)
    total_cost = (
        cement_bags * data.cement_rate
        + sand_m3 * data.sand_rate
        + agg_m3 * data.agg_rate
    )
    return {
        "wet_m3": round(wet_m3, 2),
        "dry_m3": round(dry_m3, 2),
        "cement_bags": cement_bags,
        "sand_m3": round(sand_m3, 2),
        "agg_m3": round(agg_m3, 2),
        "total_cost": round(total_cost, 2),
    }


def calc_rebar(data: RebarInput) -> dict:
    kg_per_m = (data.diameter_mm ** 2) / 162.2
    total_len_m = data.length_m * data.quantity
    total_kg = total_len_m * kg_per_m
    return {
        "kg_per_m": round(kg_per_m, 3),
        "total_len_m": round(total_len_m, 2),
        "total_kg": round(total_kg, 2),
        "total_cost": round(total_kg * data.rate_per_kg, 2),
    }


def calc_land(data: LandInput) -> dict:
    if data.system == "ropani":
        sqft = (
            data.ropani * 5476.0
            + data.aana * 342.25
            + data.paisa * 85.5625
            + data.daam * 21.390625
        )
    elif data.system == "bigha":
        sqft = data.bigha * 72900.0 + data.kattha * 3645.0 + data.dhur * 182.25
    elif data.system == "sqft":
        sqft = data.value
    else:
        sqft = data.value * 10.7639104

    r = int(sqft // 5476.0)
    rem_r = sqft % 5476.0
    a = int(rem_r // 342.25)
    rem_r %= 342.25
    p = int(rem_r // 85.5625)
    d = (rem_r % 85.5625) / 21.390625

    b = int(sqft // 72900.0)
    rem_b = sqft % 72900.0
    k = int(rem_b // 3645.0)
    dh = (rem_b % 3645.0) / 182.25

    return {
        "sqft": round(sqft, 2),
        "sqm": round(sqft / 10.7639104, 2),
        "ropani_str": f"{r} Ropani, {a} Aana, {p} Paisa, {d:.2f} Daam",
        "bigha_str": f"{b} Bigha, {k} Kattha, {dh:.2f} Dhur",
    }


def calc_tax_and_freelance(data: TaxFreelanceInput) -> dict:
    # FY 2083/84 progressive slabs for resident individuals/couples
    deduction = min(data.ssf_or_retirement_npr, 500000.0, data.annual_gross_npr / 3.0)
    taxable = max(0.0, data.annual_gross_npr - deduction)

    s1 = min(taxable, 1000000.0)
    s2 = max(0.0, min(taxable, 1500000.0) - 1000000.0)
    s3 = max(0.0, min(taxable, 2500000.0) - 1500000.0)
    s4 = max(0.0, min(taxable, 4000000.0) - 2500000.0)
    s5 = max(0.0, taxable - 4000000.0)

    first_slab_rate = 0.0 if data.uses_ssf else 0.01
    annual_tax = (
        s1 * first_slab_rate
        + s2 * 0.10
        + s3 * 0.20
        + s4 * 0.27
        + s5 * 0.29
    )

    fee_factor = max(0.05, 1.0 - (data.platform_fee_pct / 100.0))
    required_hourly_usd = (data.target_monthly_usd / fee_factor) / data.billable_hours_month

    return {
        "taxable_income_npr": round(taxable, 2),
        "annual_tax_npr": round(annual_tax, 2),
        "monthly_tax_npr": round(annual_tax / 12.0, 2),
        "net_annual_npr": round(data.annual_gross_npr - annual_tax, 2),
        "required_hourly_usd": round(required_hourly_usd, 2),
    }
