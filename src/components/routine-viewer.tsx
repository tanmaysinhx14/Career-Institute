"use client";

import { useEffect, useState } from "react";
import {
  availableRoutineBatches,
  getRoutineEmbedUrl,
  getRoutineLabel,
  normalizeRoutineBatch,
} from "@/lib/routines";

export function RoutineViewer() {
  const [selectedBatch, setSelectedBatch] = useState("");
  const [loadedBatch, setLoadedBatch] = useState("");
  const [monthYear, setMonthYear] = useState("");
  const requestedBatch = loadedBatch !== "";
  const routineUrl = getRoutineEmbedUrl(loadedBatch);

  useEffect(() => {
    const batch = normalizeRoutineBatch(new URLSearchParams(window.location.search).get("batch"));

    if (batch) {
      setSelectedBatch(batch);
      setLoadedBatch(batch);
    }
    setMonthYear(new Intl.DateTimeFormat("en-US", { month: "long", year: "numeric" }).format(new Date()));
  }, []);

  return (
    <section className="flex-grow-1 justify-content-start">
      <div className="container d-flex flex-column">
        <div className="row gx-0 align-items-center justify-content-center">
          <div className="col-12 col-lg-8 col-md-10 px-8 py-8">
            <p className="mb-4 display-4 fw-bold text-center">
              Routine Viewer
              <span className="d-block fs-3 mt-3">for {monthYear}</span>
            </p>

            <p className="my-5 mb-7 text-gray-800 fs-lg" style={{ maxWidth: "48rem" }}>
              Choose a batch to review its published routine. This is useful for faculty planning and admin oversight across active batches.
            </p>

            <form method="get" action="/routines/" className="mb-5 d-flex flex-column">
              <div className="row g-3 align-items-center justify-content-between w-100">
                <div className="col form-group">
                  <label className="form-label" htmlFor="batchSelect">Select Batch</label>
                  <select
                    className="form-select form-select-lg"
                    id="batchSelect"
                    name="batch"
                    value={selectedBatch}
                    onChange={(event) => setSelectedBatch(event.target.value)}
                    required
                  >
                    <option value="" disabled>Choose Batch for Routine Viewing</option>
                    {availableRoutineBatches.map((batch) => (
                      <option key={batch} value={batch}>{getRoutineLabel(batch)}</option>
                    ))}
                  </select>
                </div>
                <div className="col-12 col-md-auto">
                  <button
                    className="btn btn-primary rounded-pill position-relative"
                    style={{ top: "7px" }}
                    type="submit"
                  >
                    Load Routine
                  </button>
                </div>
              </div>
            </form>

            {routineUrl ? (
              <div className="d-flex justify-content-center w-100">
                <iframe
                  className="my-5"
                  style={{ width: "100%", maxWidth: "600px", height: "770px", pointerEvents: "none" }}
                  frameBorder="0"
                  src={routineUrl}
                  title={`Routine for ${getRoutineLabel(selectedBatch)}`}
                />
              </div>
            ) : requestedBatch ? (
              <div className="alert alert-light border text-center px-4 py-3 my-4" style={{ maxWidth: "42rem" }}>
                <strong>Routine not available.</strong>
                <br />
                This batch does not have a published routine link yet.
              </div>
            ) : null}
          </div>
        </div>
      </div>
    </section>
  );
}
