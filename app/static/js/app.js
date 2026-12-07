document.querySelectorAll(".tab").forEach((btn) => {
  btn.addEventListener("click", () => {
    document.querySelectorAll(".tab").forEach((b) => b.classList.remove("active"));
    document.querySelectorAll(".panel").forEach((p) => p.classList.remove("active"));
    btn.classList.add("active");
    document.getElementById("tab-" + btn.dataset.tab).classList.add("active");
  });
});

async function postJson(url, body) {
  const res = await fetch(url, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(body),
  });
  if (!res.ok) throw new Error("Validation error");
  return res.json();
}

async function runConcrete() {
  const data = await postJson("/api/concrete", {
    length_m: Number(document.getElementById("c-len").value),
    width_m: Number(document.getElementById("c-wid").value),
    depth_m: Number(document.getElementById("c-dep").value),
    cement_ratio: Number(document.getElementById("c-cem-r").value),
    sand_ratio: Number(document.getElementById("c-sand-r").value),
    agg_ratio: Number(document.getElementById("c-agg-r").value),
    cement_rate: Number(document.getElementById("r-cem").value),
    sand_rate: Number(document.getElementById("r-sand").value),
    agg_rate: Number(document.getElementById("r-agg").value),
  });
  document.getElementById("out-concrete").innerHTML =
    `Wet: <strong>${data.wet_m3} m³</strong> | Dry: <strong>${data.dry_m3} m³</strong> | Cement: <strong>${data.cement_bags} bags</strong> | Sand: <strong>${data.sand_m3} m³</strong> | Aggregate: <strong>${data.agg_m3} m³</strong> | Est. Cost: <strong>NPR ${data.total_cost.toLocaleString()}</strong>`;
}

async function runRebar() {
  const data = await postJson("/api/rebar", {
    diameter_mm: Number(document.getElementById("rb-dia").value),
    length_m: Number(document.getElementById("rb-len").value),
    quantity: Number(document.getElementById("rb-qty").value),
    rate_per_kg: Number(document.getElementById("rb-rate").value),
  });
  document.getElementById("out-rebar").innerHTML =
    `Unit Weight: <strong>${data.kg_per_m} kg/m</strong> | Total Length: <strong>${data.total_len_m} m</strong> | Total Weight: <strong>${data.total_kg} kg</strong> | Est. Cost: <strong>NPR ${data.total_cost.toLocaleString()}</strong>`;
}

async function runLand() {
  const data = await postJson("/api/land", {
    system: document.getElementById("l-sys").value,
    value: Number(document.getElementById("l-val").value),
    ropani: Number(document.getElementById("l-rop").value),
    aana: Number(document.getElementById("l-aan").value),
    paisa: Number(document.getElementById("l-pai").value),
    daam: Number(document.getElementById("l-daa").value),
    bigha: Number(document.getElementById("l-big").value),
    kattha: Number(document.getElementById("l-kat").value),
    dhur: Number(document.getElementById("l-dhu").value),
  });
  document.getElementById("out-land").innerHTML =
    `Ropani: <strong>${data.ropani_str}</strong> | Bigha: <strong>${data.bigha_str}</strong> | Area: <strong>${data.sqft} sq. ft.</strong> (${data.sqm} m²)`;
}

async function runTax() {
  const data = await postJson("/api/tax-freelance", {
    annual_gross_npr: Number(document.getElementById("t-inc").value),
    ssf_or_retirement_npr: Number(document.getElementById("t-ded").value),
    uses_ssf: document.getElementById("t-ssf").checked,
    target_monthly_usd: Number(document.getElementById("f-usd").value),
    billable_hours_month: Number(document.getElementById("f-hrs").value),
    platform_fee_pct: Number(document.getElementById("f-fee").value),
  });
  document.getElementById("out-tax").innerHTML =
    `Taxable Income: <strong>NPR ${data.taxable_income_npr.toLocaleString()}</strong> | Annual Tax: <strong>NPR ${data.annual_tax_npr.toLocaleString()}</strong> (Monthly: NPR ${data.monthly_tax_npr.toLocaleString()}) | Min. Freelance Rate: <strong>$${data.required_hourly_usd}/hr</strong>`;
}

runConcrete();
runRebar();
runLand();
runTax();
