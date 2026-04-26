"""
Generate professional Arabic ERP Excel database report.
Output: C:\Users\user\Desktop\تقرير_قاعدة_البيانات.xlsx
"""
from openpyxl import Workbook
from openpyxl.styles import (
    Font, PatternFill, Alignment, Border, Side, numbers
)
from openpyxl.utils import get_column_letter
from openpyxl.styles.numbers import FORMAT_NUMBER_COMMA_SEP1

OUTPUT_PATH = r"C:\Users\user\Desktop\تقرير_قاعدة_البيانات.xlsx"

# ── Color constants ──────────────────────────────────────────────────────────
NAVY   = "0F1F3D"
WHITE  = "FFFFFF"
GOLD   = "F59E0B"
LGOLD  = "FEF3C7"
LBLUE  = "EEF4FF"
LGRAY  = "F3F4F6"
TEAL   = "0D9488"
PURPLE = "7C3AED"
GREEN  = "059669"
BLUE   = "2563EB"
RED    = "DC2626"
BLACK  = "000000"

# ── Style factories ──────────────────────────────────────────────────────────
def hdr_font(color=WHITE, size=11, bold=True):
    return Font(name="Arial", bold=bold, color=color, size=size)

def hdr_fill(hex_color):
    return PatternFill("solid", start_color=hex_color, fgColor=hex_color)

def hdr_align(rtl=True):
    return Alignment(horizontal="center", vertical="center",
                     wrap_text=True, readingOrder=2 if rtl else 1)

def data_align(rtl=True, horizontal="right"):
    return Alignment(horizontal=horizontal, vertical="center",
                     readingOrder=2 if rtl else 1)

def thin_border():
    s = Side(style="thin", color="CCCCCC")
    return Border(left=s, right=s, top=s, bottom=s)

def medium_border():
    s = Side(style="medium", color="999999")
    return Border(left=s, right=s, top=s, bottom=s)

def apply_row_styles(ws, row, col_start, col_end, fill_hex,
                     font_color=BLACK, bold=False, rtl=True,
                     number_cols=None):
    fill = hdr_fill(fill_hex)
    for c in range(col_start, col_end + 1):
        cell = ws.cell(row=row, column=c)
        cell.fill = fill
        cell.font = Font(name="Arial", color=font_color, bold=bold, size=10)
        cell.border = thin_border()
        if number_cols and c in number_cols:
            cell.alignment = Alignment(horizontal="right", vertical="center",
                                       readingOrder=2 if rtl else 1)
            cell.number_format = '#,##0.00'
        else:
            cell.alignment = data_align(rtl, "right" if rtl else "left")

def style_header_row(ws, row, col_start, col_end, bg=NAVY, rtl=True):
    fill = hdr_fill(bg)
    for c in range(col_start, col_end + 1):
        cell = ws.cell(row=row, column=c)
        cell.fill = fill
        cell.font = hdr_font(WHITE)
        cell.alignment = hdr_align(rtl)
        cell.border = thin_border()

def set_col_widths(ws, widths):
    for col_letter, w in widths.items():
        ws.column_dimensions[col_letter].width = max(15, min(50, w))

def set_rtl(ws):
    ws.sheet_view.rightToLeft = True

def style_totals_row(ws, row, col_start, col_end, number_cols=None, rtl=True):
    fill = hdr_fill(LGRAY)
    for c in range(col_start, col_end + 1):
        cell = ws.cell(row=row, column=c)
        cell.fill = fill
        cell.font = Font(name="Arial", color=BLACK, bold=True, size=10)
        cell.border = thin_border()
        if number_cols and c in number_cols:
            cell.alignment = Alignment(horizontal="right", vertical="center",
                                       readingOrder=2 if rtl else 1)
            cell.number_format = '#,##0.00'
        else:
            cell.alignment = data_align(rtl)


# ═══════════════════════════════════════════════════════════════════════════
# SHEET 1 — ملخص النظام
# ═══════════════════════════════════════════════════════════════════════════
def build_summary(wb):
    ws = wb.active
    ws.title = "ملخص النظام"
    set_rtl(ws)
    ws.sheet_properties.tabColor = GOLD
    ws.row_dimensions[1].height = 40
    ws.row_dimensions[2].height = 20
    ws.row_dimensions[3].height = 20

    # Title (merged A1:D1)
    ws.merge_cells("A1:D1")
    t = ws["A1"]
    t.value = "تقرير قاعدة البيانات — Turnkey ERP"
    t.font = Font(name="Arial", bold=True, size=16, color=NAVY)
    t.alignment = Alignment(horizontal="center", vertical="center", readingOrder=2)
    t.fill = hdr_fill(LGOLD)
    t.border = medium_border()

    # Meta info
    ws["A2"] = "التاريخ:"
    ws["B2"] = "2026-04-19"
    ws["A3"] = "الشركة:"
    ws["B3"] = "شركة مقاولات كهربائية تسليم مفتاح"
    for r in [2, 3]:
        for c in [1, 2]:
            cell = ws.cell(row=r, column=c)
            cell.font = Font(name="Arial", size=10, bold=(c == 1), color=NAVY)
            cell.alignment = data_align()

    # ── KPI TABLE ────────────────────────────────────────────────────────────
    row = 5
    ws.cell(row=row, column=1).value = "مؤشرات النظام"
    ws.merge_cells(f"A{row}:B{row}")
    style_header_row(ws, row, 1, 2, NAVY)

    row += 1
    style_header_row(ws, row, 1, 2, NAVY)
    ws.cell(row=row, column=1).value = "الوصف"
    ws.cell(row=row, column=2).value = "العدد"

    kpis = [
        ("إجمالي الشركات", 1),
        ("إجمالي المستخدمين", 5),
        ("إجمالي الموردين", 2),
        ("وثائق الموردين", 3),
        ("المشاريع", 1),
        ("أوامر الشراء", 2),
        ("بنود أوامر الشراء", 5),
        ("طلبات عروض الأسعار", 1),
        ("فئات المواد", 26),
        ("الـ Submittals", 210),
        ("المستودعات", 1),
        ("الأدوار (Roles)", 8),
    ]
    for i, (desc, val) in enumerate(kpis):
        row += 1
        fill_hex = LBLUE if i % 2 == 0 else WHITE
        ws.cell(row=row, column=1).value = desc
        ws.cell(row=row, column=2).value = val
        apply_row_styles(ws, row, 1, 2, fill_hex, number_cols=[2])

    # ── FINANCIAL SUMMARY ────────────────────────────────────────────────────
    row += 2
    ws.merge_cells(f"A{row}:C{row}")
    ws.cell(row=row, column=1).value = "الملخص المالي"
    style_header_row(ws, row, 1, 3, GOLD)
    ws.cell(row=row, column=1).font = Font(name="Arial", bold=True, size=11, color=WHITE)

    row += 1
    style_header_row(ws, row, 1, 3, GOLD)
    ws.cell(row=row, column=1).value = "البيان"
    ws.cell(row=row, column=2).value = "القيمة (ريال)"
    ws.cell(row=row, column=3).value = "ملاحظة"

    fin_start = row + 1
    financials = [
        ("قيمة عقد مشروع انشاء محطة الحريق", 51550840.00, "PRJ-2026-0001"),
        ("إجمالي PO-2026-0001 (السويدي)", 499782.23, "شامل ضريبة 15%"),
        ("إجمالي PO-2026-0002 (Elsewedy Electric)", 4968000.00, "شامل ضريبة 15%"),
        ("إجمالي قيمة أوامر الشراء", None, ""),
        ("نسبة أوامر الشراء من قيمة العقد", None, ""),
    ]

    # We'll track the rows for formulas
    po1_row = fin_start + 1
    po2_row = fin_start + 2
    total_po_row = fin_start + 3
    pct_row = fin_start + 4
    contract_row = fin_start

    for i, (desc, val, note) in enumerate(financials):
        r = fin_start + i
        fill_hex = LGOLD if i % 2 == 0 else WHITE
        ws.cell(row=r, column=1).value = desc
        ws.cell(row=r, column=3).value = note
        if val is not None:
            ws.cell(row=r, column=2).value = val
        apply_row_styles(ws, r, 1, 3, fill_hex, number_cols=[2])

    # Totals & formula rows
    ws.cell(row=total_po_row, column=2).value = f"=B{po1_row}+B{po2_row}"
    ws.cell(row=total_po_row, column=2).number_format = '#,##0.00'
    ws.cell(row=total_po_row, column=1).font = Font(name="Arial", bold=True, size=10, color=BLACK)

    ws.cell(row=pct_row, column=2).value = f"=B{total_po_row}/B{contract_row}"
    ws.cell(row=pct_row, column=2).number_format = '0.00%'
    ws.cell(row=pct_row, column=1).font = Font(name="Arial", bold=True, size=10, color=BLACK)

    row = pct_row

    # ── SUBMITTALS STATUS TABLE ──────────────────────────────────────────────
    row += 2
    ws.merge_cells(f"A{row}:B{row}")
    ws.cell(row=row, column=1).value = "توزيع حالات الـ Submittals"
    style_header_row(ws, row, 1, 2, NAVY)

    row += 1
    style_header_row(ws, row, 1, 2, NAVY)
    ws.cell(row=row, column=1).value = "الحالة"
    ws.cell(row=row, column=2).value = "العدد"

    sub_data = [
        ("Approved", 88),
        ("Approved with note", 77),
        ("Approved with comment", 19),
        ("Under Review", 16),
        ("Comments", 6),
        ("أخرى", 4),
    ]
    sub_start = row + 1
    for i, (st, cnt) in enumerate(sub_data):
        row += 1
        fill_hex = LBLUE if i % 2 == 0 else WHITE
        ws.cell(row=row, column=1).value = st
        ws.cell(row=row, column=2).value = cnt
        apply_row_styles(ws, row, 1, 2, fill_hex, number_cols=[2])

    # Totals
    row += 1
    ws.cell(row=row, column=1).value = "الإجمالي"
    ws.cell(row=row, column=2).value = f"=SUM(B{sub_start}:B{row-1})"
    ws.cell(row=row, column=2).number_format = '#,##0'
    style_totals_row(ws, row, 1, 2, number_cols=[2])

    set_col_widths(ws, {"A": 38, "B": 22, "C": 30, "D": 20})


# ═══════════════════════════════════════════════════════════════════════════
# SHEET 2 — المستخدمون
# ═══════════════════════════════════════════════════════════════════════════
def build_users(wb):
    ws = wb.create_sheet("المستخدمون")
    set_rtl(ws)
    ws.sheet_properties.tabColor = BLUE

    headers = ["ID", "الاسم", "البريد الإلكتروني", "المسمى الوظيفي", "الحالة"]
    for c, h in enumerate(headers, 1):
        ws.cell(row=1, column=c).value = h
    style_header_row(ws, 1, 1, len(headers))

    users = [
        (1, "Super Admin", "admin@turnkey-erp.com", "System Administrator", "نشط"),
        (2, "Ahmed Al-Rashid", "procurement@turnkey-erp.com", "Procurement Manager", "نشط"),
        (3, "Khalid Al-Omar", "projects@turnkey-erp.com", "Project Manager", "نشط"),
        (4, "Sara Al-Mutairi", "warehouse@turnkey-erp.com", "Warehouse Manager", "نشط"),
        (5, "Mohammed Al-Zahrani", "finance@turnkey-erp.com", "Finance Manager", "نشط"),
    ]
    for i, row_data in enumerate(users):
        r = i + 2
        fill_hex = LBLUE if i % 2 == 0 else WHITE
        for c, val in enumerate(row_data, 1):
            ws.cell(row=r, column=c).value = val
        apply_row_styles(ws, r, 1, len(headers), fill_hex)

    set_col_widths(ws, {"A": 6, "B": 22, "C": 32, "D": 24, "E": 12})


# ═══════════════════════════════════════════════════════════════════════════
# SHEET 3 — الموردون
# ═══════════════════════════════════════════════════════════════════════════
def build_vendors(wb):
    ws = wb.create_sheet("الموردون")
    set_rtl(ws)
    ws.sheet_properties.tabColor = GREEN

    headers = ["الكود", "الاسم", "الفئة", "الحالة", "المدينة",
               "الهاتف", "البريد الإلكتروني", "السجل التجاري",
               "الرقم الضريبي", "حد الائتمان (ريال)"]
    for c, h in enumerate(headers, 1):
        ws.cell(row=1, column=c).value = h
    style_header_row(ws, 1, 1, len(headers))

    vendors = [
        ("1", "السويدي", "material", "active", "الرياض",
         "0508185756", "Ahmedehab050@gmail.com", "123", "321", 0.00),
        ("SB-TK-SWD", "Elsewedy Electric", "material", "active", "الرياض",
         "+966535870642", "ahm.amer@Elsewedy.com", "7001543292", "31096386130003", 0.00),
    ]
    for i, row_data in enumerate(vendors):
        r = i + 2
        fill_hex = LBLUE if i % 2 == 0 else WHITE
        for c, val in enumerate(row_data, 1):
            ws.cell(row=r, column=c).value = val
        apply_row_styles(ws, r, 1, len(headers), fill_hex, number_cols=[10])

    set_col_widths(ws, {
        "A": 14, "B": 22, "C": 14, "D": 12, "E": 14,
        "F": 18, "G": 30, "H": 16, "I": 20, "J": 20
    })


# ═══════════════════════════════════════════════════════════════════════════
# SHEET 4 — وثائق الموردين
# ═══════════════════════════════════════════════════════════════════════════
def build_vendor_docs(wb):
    ws = wb.create_sheet("وثائق الموردين")
    set_rtl(ws)
    ws.sheet_properties.tabColor = "16A34A"

    headers = ["ID", "اسم المورد", "نوع المستند", "اسم المستند",
               "مسار الملف", "تاريخ الرفع"]
    for c, h in enumerate(headers, 1):
        ws.cell(row=1, column=c).value = h
    style_header_row(ws, 1, 1, len(headers))

    docs = [
        (1, "السويدي", "other", "Master_Sheet", "vendors/1/documents/oyTl5...", "2026-04-06"),
        (2, "Elsewedy Electric", "other", "السجل التجاري", "vendors/2/documents/k2cJq...", "2026-04-14"),
        (3, "Elsewedy Electric", "certificate", "شهادة القيمة المضافة", "vendors/2/documents/jhRod...", "2026-04-14"),
    ]
    for i, row_data in enumerate(docs):
        r = i + 2
        fill_hex = LBLUE if i % 2 == 0 else WHITE
        for c, val in enumerate(row_data, 1):
            ws.cell(row=r, column=c).value = val
        apply_row_styles(ws, r, 1, len(headers), fill_hex)

    set_col_widths(ws, {"A": 6, "B": 22, "C": 16, "D": 24, "E": 40, "F": 16})


# ═══════════════════════════════════════════════════════════════════════════
# SHEET 5 — المشاريع
# ═══════════════════════════════════════════════════════════════════════════
def build_projects(wb):
    ws = wb.create_sheet("المشاريع")
    set_rtl(ws)
    ws.sheet_properties.tabColor = PURPLE

    headers = ["الكود", "اسم المشروع", "العميل", "الحالة",
               "نسبة الإنجاز", "قيمة العقد (ريال)",
               "الميزانية (ريال)", "التكلفة الفعلية (ريال)",
               "تاريخ البداية", "تاريخ النهاية", "مدير المشروع"]
    for c, h in enumerate(headers, 1):
        ws.cell(row=1, column=c).value = h
    style_header_row(ws, 1, 1, len(headers))

    row_data = ("PRJ-2026-0001", "انشاء محطة الحريق", "السعودية للطاقة",
                "active", "0%", 51550840.00, 0.00, 0.00, "—", "—", "غير محدد")
    for c, val in enumerate(row_data, 1):
        ws.cell(row=2, column=c).value = val
    apply_row_styles(ws, 2, 1, len(headers), LBLUE, number_cols=[6, 7, 8])

    set_col_widths(ws, {
        "A": 18, "B": 28, "C": 22, "D": 12, "E": 14,
        "F": 22, "G": 20, "H": 22, "I": 16, "J": 16, "K": 18
    })


# ═══════════════════════════════════════════════════════════════════════════
# SHEET 6 — أوامر الشراء
# ═══════════════════════════════════════════════════════════════════════════
def build_purchase_orders(wb):
    ws = wb.create_sheet("أوامر الشراء")
    set_rtl(ws)
    ws.sheet_properties.tabColor = TEAL

    headers = ["رقم الأمر", "رقم المرجع", "المورد", "الحالة",
               "تاريخ الأمر", "المجموع قبل الضريبة (ريال)",
               "الضريبة (ريال)", "الإجمالي مع الضريبة (ريال)"]
    for c, h in enumerate(headers, 1):
        ws.cell(row=1, column=c).value = h
    style_header_row(ws, 1, 1, len(headers))

    pos = [
        ("PO-2026-0001", "SB-TK-SWD-25-058", "السويدي", "approved",
         "2025-04-12", 434593.25, 65188.99, 499782.23),
        ("PO-2026-0002", "QC4870/24", "Elsewedy Electric", "approved",
         "2024-12-23", 4320000.00, 648000.00, 4968000.00),
    ]
    num_cols = [6, 7, 8]
    for i, row_data in enumerate(pos):
        r = i + 2
        fill_hex = LBLUE if i % 2 == 0 else WHITE
        for c, val in enumerate(row_data, 1):
            ws.cell(row=r, column=c).value = val
        apply_row_styles(ws, r, 1, len(headers), fill_hex, number_cols=num_cols)

    # Totals row
    total_row = len(pos) + 2
    ws.cell(row=total_row, column=1).value = "الإجمالي"
    data_start = 2
    data_end = total_row - 1
    for c in [6, 7, 8]:
        col = get_column_letter(c)
        ws.cell(row=total_row, column=c).value = f"=SUM({col}{data_start}:{col}{data_end})"
        ws.cell(row=total_row, column=c).number_format = '#,##0.00'
    style_totals_row(ws, total_row, 1, len(headers), number_cols=num_cols)

    set_col_widths(ws, {
        "A": 18, "B": 22, "C": 20, "D": 12,
        "E": 16, "F": 26, "G": 20, "H": 28
    })


# ═══════════════════════════════════════════════════════════════════════════
# SHEET 7 — بنود أوامر الشراء
# ═══════════════════════════════════════════════════════════════════════════
def build_po_items(wb):
    ws = wb.create_sheet("بنود أوامر الشراء")
    set_rtl(ws)
    ws.sheet_properties.tabColor = "0E7490"

    headers = ["أمر الشراء", "اسم البند", "الوحدة", "الكمية",
               "سعر الوحدة (ريال)", "خصم%", "ضريبة%", "الإجمالي (ريال)"]
    for c, h in enumerate(headers, 1):
        ws.cell(row=1, column=c).value = h
    style_header_row(ws, 1, 1, len(headers))

    items = [
        ("PO-2026-0001", "1x50 CU/XLPE/PVC 8.7/15 kV MV-T",      "م", 0.060, 91052.55,  "0%", "15%", 6282.63),
        ("PO-2026-0001", "1x500 CU/XLPE/PVC 18/30 kV MV-T",       "م", 0.510, 281943.38, "0%", "15%", 165359.79),
        ("PO-2026-0001", "1x630 CU/XLPE/PVC 8.7/15 kV MV-T",      "م", 0.656, 342144.23, "0%", "15%", 258113.61),
        ("PO-2026-0001", "3x300 CU/XLPE/STA/PVC 8.7/15 kV MV-T",  "م", 0.090, 676581.73, "0%", "15%", 70026.21),
        ("PO-2026-0002", "3x240 CU/XLPE/STA/PVC 36 kV MV-T",      "KM", 12.000, 360000.00, "0%", "15%", 4968000.00),
    ]
    num_cols = [4, 5, 8]
    for i, row_data in enumerate(items):
        r = i + 2
        fill_hex = LBLUE if i % 2 == 0 else WHITE
        for c, val in enumerate(row_data, 1):
            ws.cell(row=r, column=c).value = val
        apply_row_styles(ws, r, 1, len(headers), fill_hex, number_cols=num_cols)
        # Qty format
        ws.cell(row=r, column=4).number_format = '#,##0.000'

    # Totals
    total_row = len(items) + 2
    ws.cell(row=total_row, column=1).value = "الإجمالي"
    for c in [4, 5, 8]:
        col = get_column_letter(c)
        ws.cell(row=total_row, column=c).value = f"=SUM({col}2:{col}{total_row-1})"
        ws.cell(row=total_row, column=c).number_format = '#,##0.00'
    style_totals_row(ws, total_row, 1, len(headers), number_cols=num_cols)
    ws.cell(row=total_row, column=4).number_format = '#,##0.000'

    set_col_widths(ws, {
        "A": 16, "B": 42, "C": 8, "D": 10,
        "E": 22, "F": 8, "G": 8, "H": 20
    })


# ═══════════════════════════════════════════════════════════════════════════
# SHEET 8 — طلبات عروض الأسعار
# ═══════════════════════════════════════════════════════════════════════════
def build_rfqs(wb):
    ws = wb.create_sheet("طلبات عروض الأسعار")
    set_rtl(ws)
    ws.sheet_properties.tabColor = "6D28D9"

    headers = ["رقم الطلب", "رقم المرجع", "المورد", "المشروع",
               "الحالة", "تاريخ الإصدار", "آخر موعد", "العملة"]
    for c, h in enumerate(headers, 1):
        ws.cell(row=1, column=c).value = h
    style_header_row(ws, 1, 1, len(headers))

    row_data = ("RFQ-2026-0001", "QC4870/24", "Elsewedy Electric",
                "PRJ-2026-0001", "draft", "2025-01-01", "2025-02-01", "SAR")
    for c, val in enumerate(row_data, 1):
        ws.cell(row=2, column=c).value = val
    apply_row_styles(ws, 2, 1, len(headers), LBLUE)

    set_col_widths(ws, {
        "A": 18, "B": 16, "C": 20, "D": 18,
        "E": 12, "F": 16, "G": 16, "H": 12
    })


# ═══════════════════════════════════════════════════════════════════════════
# SHEET 9 — الـ Submittals
# ═══════════════════════════════════════════════════════════════════════════
def build_submittals(wb):
    ws = wb.create_sheet("الـ Submittals")
    set_rtl(ws)
    ws.sheet_properties.tabColor = "EA580C"

    # Title
    ws.merge_cells("A1:C1")
    ws["A1"].value = "ملخص الـ Submittals"
    ws["A1"].font = Font(name="Arial", bold=True, size=13, color=NAVY)
    ws["A1"].alignment = Alignment(horizontal="center", vertical="center", readingOrder=2)
    ws["A1"].fill = hdr_fill(LGOLD)
    ws.row_dimensions[1].height = 30

    # By Family table
    ws.cell(row=3, column=1).value = "توزيع حسب التصنيف"
    ws.merge_cells("A3:B3")
    style_header_row(ws, 3, 1, 2, NAVY)

    style_header_row(ws, 4, 1, 2, NAVY)
    ws.cell(row=4, column=1).value = "التصنيف"
    ws.cell(row=4, column=2).value = "العدد"

    families = [
        ("General", 114),
        ("Civil", 58),
        ("ROUTE", 14),
        ("Electrical", 13),
        ("HVAC", 11),
    ]
    fam_start = 5
    for i, (fam, cnt) in enumerate(families):
        r = fam_start + i
        fill_hex = LBLUE if i % 2 == 0 else WHITE
        ws.cell(row=r, column=1).value = fam
        ws.cell(row=r, column=2).value = cnt
        apply_row_styles(ws, r, 1, 2, fill_hex, number_cols=[2])

    total_fam_row = fam_start + len(families)
    ws.cell(row=total_fam_row, column=1).value = "الإجمالي"
    ws.cell(row=total_fam_row, column=2).value = f"=SUM(B{fam_start}:B{total_fam_row-1})"
    ws.cell(row=total_fam_row, column=2).number_format = '#,##0'
    style_totals_row(ws, total_fam_row, 1, 2, number_cols=[2])

    # By Status table (column E-F)
    ws.cell(row=3, column=5).value = "توزيع حسب الحالة"
    ws.merge_cells("E3:F3")
    style_header_row(ws, 3, 5, 6, NAVY)

    style_header_row(ws, 4, 5, 6, NAVY)
    ws.cell(row=4, column=5).value = "الحالة"
    ws.cell(row=4, column=6).value = "العدد"

    statuses = [
        ("Approved", 88),
        ("Approved with note", 77),
        ("Approved with comment", 19),
        ("Under Review", 16),
        ("Comments", 6),
        ("أخرى", 4),
    ]
    st_start = 5
    for i, (st, cnt) in enumerate(statuses):
        r = st_start + i
        fill_hex = LBLUE if i % 2 == 0 else WHITE
        ws.cell(row=r, column=5).value = st
        ws.cell(row=r, column=6).value = cnt
        apply_row_styles(ws, r, 5, 6, fill_hex, number_cols=[6])

    total_st_row = st_start + len(statuses)
    ws.cell(row=total_st_row, column=5).value = "الإجمالي"
    ws.cell(row=total_st_row, column=6).value = f"=SUM(F{st_start}:F{total_st_row-1})"
    ws.cell(row=total_st_row, column=6).number_format = '#,##0'
    style_totals_row(ws, total_st_row, 5, 6, number_cols=[6])

    set_col_widths(ws, {"A": 26, "B": 12, "C": 8, "D": 8, "E": 26, "F": 12})


# ═══════════════════════════════════════════════════════════════════════════
# SHEET 10 — فئات المواد
# ═══════════════════════════════════════════════════════════════════════════
def build_item_categories(wb):
    ws = wb.create_sheet("فئات المواد")
    set_rtl(ws)
    ws.sheet_properties.tabColor = "D97706"

    headers = ["ID", "الكود", "الاسم"]
    for c, h in enumerate(headers, 1):
        ws.cell(row=1, column=c).value = h
    style_header_row(ws, 1, 1, len(headers))

    categories = [
        (1,  "CAB",     "Cables & Wires"),
        (2,  "CAB-PWR", "Power Cables"),
        (3,  "CAB-CTL", "Control Cables"),
        (4,  "CAB-DAT", "Data Cables"),
        (5,  "CAB-FO",  "Fiber Optic"),
        (6,  "SWG",     "Switchgear & Panels"),
        (7,  "SWG-LV",  "LV Switchboards"),
        (8,  "SWG-MV",  "MV Switchgear"),
        (9,  "SWG-DB",  "Distribution Boards"),
        (10, "SWG-CP",  "Control Panels"),
    ]
    for i, row_data in enumerate(categories):
        r = i + 2
        fill_hex = LBLUE if i % 2 == 0 else WHITE
        for c, val in enumerate(row_data, 1):
            ws.cell(row=r, column=c).value = val
        apply_row_styles(ws, r, 1, len(headers), fill_hex)

    # Note row
    note_row = len(categories) + 2
    ws.cell(row=note_row, column=1).value = "..."
    ws.cell(row=note_row, column=2).value = "..."
    ws.cell(row=note_row, column=3).value = "... and 16 more categories (total 26)"
    for c in range(1, 4):
        cell = ws.cell(row=note_row, column=c)
        cell.font = Font(name="Arial", italic=True, color="888888", size=10)
        cell.alignment = data_align()
        cell.border = thin_border()

    set_col_widths(ws, {"A": 8, "B": 14, "C": 30})


# ═══════════════════════════════════════════════════════════════════════════
# SHEET 11 — الأدوار والصلاحيات
# ═══════════════════════════════════════════════════════════════════════════
def build_roles(wb):
    ws = wb.create_sheet("الأدوار والصلاحيات")
    set_rtl(ws)
    ws.sheet_properties.tabColor = RED

    headers = ["ID", "اسم الدور", "الوصف"]
    for c, h in enumerate(headers, 1):
        ws.cell(row=1, column=c).value = h
    style_header_row(ws, 1, 1, len(headers))

    roles = [
        (1, "super_admin",          "مدير النظام الأعلى"),
        (2, "procurement_manager",  "مدير المشتريات"),
        (3, "procurement_officer",  "موظف مشتريات"),
        (4, "warehouse_manager",    "مدير المستودع"),
        (5, "project_manager",      "مدير المشروع"),
        (6, "site_engineer",        "مهندس الموقع"),
        (7, "finance_manager",      "مدير المالية"),
        (8, "viewer",               "مشاهد فقط"),
    ]
    for i, row_data in enumerate(roles):
        r = i + 2
        fill_hex = LBLUE if i % 2 == 0 else WHITE
        for c, val in enumerate(row_data, 1):
            ws.cell(row=r, column=c).value = val
        apply_row_styles(ws, r, 1, len(headers), fill_hex)

    set_col_widths(ws, {"A": 6, "B": 26, "C": 28})


# ═══════════════════════════════════════════════════════════════════════════
# MAIN
# ═══════════════════════════════════════════════════════════════════════════
def main():
    wb = Workbook()

    build_summary(wb)
    build_users(wb)
    build_vendors(wb)
    build_vendor_docs(wb)
    build_projects(wb)
    build_purchase_orders(wb)
    build_po_items(wb)
    build_rfqs(wb)
    build_submittals(wb)
    build_item_categories(wb)
    build_roles(wb)

    wb.save(OUTPUT_PATH)
    print(f"Saved: {OUTPUT_PATH}")


if __name__ == "__main__":
    main()
