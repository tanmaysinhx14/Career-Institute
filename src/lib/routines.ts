const routineEntries = [
  { code: "5-CBSE-NULL", sheet: "CBSE", cell: "A1", range: "A1%3AF34" },
  { code: "6-CBSE-NULL", sheet: "CBSE", cell: "H1", range: "H1%3AM34" },
  { code: "7-CBSE-NULL", sheet: "CBSE", cell: "O1", range: "O1%3AT34" },
  { code: "8-CBSE-NULL", sheet: "CBSE", cell: "V1", range: "V1%3AAA34" },
  { code: "9-CBSE-NULL", sheet: "CBSE", cell: "AC1", range: "AC1%3AAH34" },
  { code: "10-CBSE-NULL", sheet: "CBSE", cell: "AQ1", range: "AQ1%3AAV34" },
  { code: "11-CBSE-Science", sheet: "CBSE", cell: "BE1", range: "BE1%3ABJ34" },
  { code: "11-CBSE-Arts", sheet: "Bihar%20Board", cell: "AJ1", range: "AJ1%3AAO34" },
  { code: "11-CBSE-Humanities", sheet: "Bihar%20Board", cell: "AQ1", range: "AQ1%3AAV34" },
  { code: "12-CBSE-Science", sheet: "CBSE", cell: "BL1", range: "BL1%3ABQ34" },
  { code: "12-CBSE-Arts", sheet: "Bihar%20Board", cell: "BL1", range: "BL1%3ABQ34" },
  { code: "12-CBSE-Humanities", sheet: "Bihar%20Board", cell: "AX1", range: "AX1%3ABC34" },
  { code: "7-BSEB-NULL", sheet: "Bihar%20Board", cell: "A1", range: "A1%3AF34" },
  { code: "8-BSEB-NULL", sheet: "Bihar%20Board", cell: "H1", range: "H1%3AM34" },
  { code: "9-BSEB-NULL", sheet: "Bihar%20Board", cell: "O1", range: "O1%3AT34" },
  { code: "10-BSEB-NULL", sheet: "Bihar%20Board", cell: "V1", range: "V1%3AAA34" },
  { code: "11-BSEB-Science", sheet: "Bihar%20Board", cell: "AC1", range: "AC1%3AAH34" },
  { code: "11-BSEB-Arts", sheet: "Bihar%20Board", cell: "AJ1", range: "AJ1%3AAO34" },
  { code: "12-BSEB-Science", sheet: "Bihar%20Board", cell: "AJ1", range: "AJ1%3AAO34" },
  { code: "12-BSEB-Arts", sheet: "Bihar%20Board", cell: "BL1", range: "BL1%3ABQ34" },
] as const;

export function normalizeRoutineBatch(batchCode: string | null) {
  if (!batchCode) return null;

  const trimmedBatchCode = batchCode.trim();
  return /^\d+-(CBSE|BSEB|ICSE)$/.test(trimmedBatchCode)
    ? `${trimmedBatchCode}-NULL`
    : trimmedBatchCode;
}

export function getRoutineLabel(batchCode: string) {
  const [classNumber, board, stream] = batchCode.split("-");
  return `${classNumber} ${board}${stream && stream !== "NULL" ? ` (${stream})` : ""}`;
}

export function getRoutineEmbedUrl(batchCode: string | null) {
  const normalizedBatchCode = normalizeRoutineBatch(batchCode);
  const routine = routineEntries.find(({ code }) => code === normalizedBatchCode);

  if (!routine) return null;

  const sheetReference = `'${routine.sheet}'!`;
  return `https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=${sheetReference}${routine.cell}&Item=${sheetReference}${routine.range}&wdInConfigurator=True&wdInConfigurator=True`;
}

export const availableRoutineBatches = routineEntries.map(({ code }) => code);
