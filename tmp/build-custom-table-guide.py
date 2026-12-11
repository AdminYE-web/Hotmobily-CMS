from pathlib import Path
from docx import Document
from docx.shared import Pt, Cm, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

d = Document()
s = d.sections[0]
s.page_width, s.page_height = Cm(21), Cm(29.7)
s.top_margin, s.bottom_margin = Cm(1.85), Cm(1.75)
s.left_margin = s.right_margin = Cm(2.1)
d.core_properties.title = 'คู่มือการใช้งาน Custom Table'
d.core_properties.subject = 'การจัดตารางและแสดงวันจัดส่งในหน้า Product Content'
d.core_properties.author = 'Hotmobily'

def font(style, size, color, bold=False):
    f = style.font
    f.name, f.size, f.color.rgb, f.bold = 'Leelawadee UI', Pt(size), RGBColor.from_string(color), bold
    rpr = style.element.get_or_add_rPr()
    fonts = rpr.rFonts
    for attr, value in [('cs','Leelawadee UI'), ('eastAsia','Yu Gothic')]:
        fonts.set(qn('w:'+attr), value)
    for key, value in [('szCs',str(size*2)),('bCs','1' if bold else '0')]:
        e = OxmlElement('w:'+key)
        e.set(qn('w:val'),value)
        rpr.append(e)

for name, size, color, bold in [
    ('Normal', 11, '243344', False), ('Title', 27, '000000', True),
    ('Subtitle', 12, '486475', False), ('Heading 1', 20, '153E53', True),
    ('Heading 2', 14, '153E53', True), ('Footer', 9, '486475', False)
]:
    font(d.styles[name], size, color, bold)
normal = d.styles['Normal'].paragraph_format
normal.space_after, normal.line_spacing = Pt(7), 1.18
for name, before, after in [('Title',0,8),('Subtitle',0,16),('Heading 1',0,10),('Heading 2',15,5)]:
    fmt = d.styles[name].paragraph_format
    fmt.space_before, fmt.space_after = Pt(before), Pt(after)
    fmt.keep_with_next = True
for style_name in ['Title', 'Subtitle']:
    pp = d.styles[style_name].element.get_or_add_pPr()
    for node in pp.findall(qn('w:pBdr')):
        pp.remove(node)

def p(text, style=None):
    par = d.add_paragraph(style=style)
    for i, value in enumerate(text.split('**')):
        if not value:
            continue
        run = par.add_run(value)
        if i % 2:
            run.bold = True
            b = OxmlElement('w:bCs')
            run._element.get_or_add_rPr().append(b)
    return par

def step(n, text):
    par = p(f'**{n}.**  {text}')
    par.paragraph_format.left_indent = Cm(.54)
    par.paragraph_format.first_line_indent = Cm(-.54)
    par.paragraph_format.keep_together = True

def table(headers, rows, widths):
    t = d.add_table(rows=0, cols=len(headers))
    t.autofit = False
    for col, width in zip(t.columns, widths):
        col.width = Cm(width)
    for i, values in enumerate([headers, *rows]):
        row = t.add_row()
        trpr = row._tr.get_or_add_trPr()
        trpr.append(OxmlElement('w:cantSplit'))
        if i == 0:
            trpr.append(OxmlElement('w:tblHeader'))
        for cell, val, width in zip(row.cells, values, widths):
            cell.width = Cm(width)
            shade = OxmlElement('w:shd')
            shade.set(qn('w:fill'), '153E53' if i == 0 else ('EEF4F7' if i%2 else 'F8FAFB'))
            cell._tc.get_or_add_tcPr().append(shade)
            par = cell.paragraphs[0]
            par.paragraph_format.space_before = Pt(5)
            par.paragraph_format.space_after = Pt(5)
            run = par.add_run(val)
            if i == 0:
                run.bold = True
                run.font.color.rgb = RGBColor.from_string('FFFFFF')

footer = s.footer.paragraphs[0]
footer.alignment = WD_ALIGN_PARAGRAPH.RIGHT
footer.add_run('Custom Table   /   ')
field = OxmlElement('w:fldSimple')
field.set(qn('w:instr'), 'PAGE')
footer._p.append(field)

p('คู่มือการใช้งาน Custom Table', 'Title')
p('สำหรับผู้ดูแลหน้า Product Content ของ Hotmobily', 'Subtitle')
p('ใช้ Custom Table เพื่อจัดตารางข้อมูลสินค้า เช่น ตารางราคา สเปก และวันจัดส่งโดยประมาณ คุณสามารถแก้ข้อความและโครงตารางจากพรีวิว แล้วบันทึกเป็น Preset เพื่อนำไปใช้กับสินค้าอื่นได้')
p('เปิดตัวแก้ไขและสร้างตาราง', 'Heading 2')
step(1, 'เข้า **Product Content** ของสินค้าที่ต้องการ แล้วเปิดบล็อก **Custom Table** หากไม่มีบล็อก ให้เพิ่ม Custom Table ใน Product Layout ที่สินค้านั้นใช้อยู่ก่อน')
step(2, 'กรอก **Table Title** และ **Description** หากต้องการให้มีหัวข้อหรือคำอธิบายเหนือตาราง')
step(3, 'กด **Go to Preview** แล้วคลิกช่องที่ต้องการพิมพ์ข้อความ ช่องคำนวณวันจัดส่งให้ตั้งผ่านไอคอนปฏิทิน')
p('จัดแถวและคอลัมน์จากพรีวิว', 'Heading 2')
table(['สิ่งที่ต้องการทำ', 'ปุ่มหรือวิธีทำ'], [
    ('เพิ่มหรือลบแถว', 'เลือกแถวจาก Row หรือคลิกช่องในแถว แล้วกด Add row หรือ Delete row'),
    ('เพิ่มช่องเฉพาะแถว', 'เลือกแถว แล้วกด Add cell to row'),
    ('เพิ่มหรือลบคอลัมน์', 'เลือกตำแหน่งจาก Column แล้วกด Add column หรือ Delete column'),
    ('รวมหรือลบหลายช่อง', 'กด Select cells แล้วเลือกช่อง กด Merge cells เพื่อรวมช่องที่ติดกันเป็นสี่เหลี่ยม หรือ Delete cells เพื่อลบ'),
    ('ปรับขนาดและรูปแบบ', 'ลากขอบขวาเพื่อปรับความกว้าง ลากขอบล่างเพื่อปรับความสูง กดไอคอนดินสอเพื่อเปิดการตั้งค่าของช่อง'),
], [5.0, 11.8])
p('ใช้ **Row layout** หรือ **Advanced row and cell settings** เมื่อต้องการกำหนด Width (%), Row Span, สีพื้นหลัง สีข้อความ หรือการจัดแนว ความกว้างของทุกแถวรวมช่องที่คร่อมมาจากแถวก่อนหน้าต้องเท่ากับ 100%')

d.add_page_break()
p('ตั้งวันจัดส่งอัตโนมัติ', 'Heading 1')
p('ค่าที่กรอกใน **Business days** คือจำนวนวันที่ใช้คำนวณของช่องนั้น เช่น ใส่ 10 สำหรับแถวจำนวนสินค้าที่ใช้เวลาผลิต 10 วัน')
step(1, 'เปิด **Enable calculated shipping dates** ในส่วน **Shipping dates and business days** ของ Custom Table')
step(2, 'กดไอคอนปฏิทินในช่องวันจัดส่งของพรีวิว ใส่ **Business days** เช่น 10 ติ๊ก **Calculate shipping date** แล้วกด **Apply**')
step(3, 'ทำซ้ำสำหรับแต่ละช่องที่ต้องการคำนวณวันจัดส่ง ใส่จำนวนวันต่างกันได้ตามแถวหรือคอลัมน์ ช่องวันที่สามารถเว้น **Content** ว่างได้')
step(4, 'ลองเลือก **Preview reference date (JST)** เพื่อจำลองวันอ้างอิง วันที่ที่เลือกจะถือเป็นเวลาก่อนเที่ยงญี่ปุ่น ล้างช่องนี้เพื่อกลับไปใช้เวลาปัจจุบัน')
p('หรือเปิดการตั้งค่ารายช่องด้วยไอคอนดินสอ แล้วกรอก **Business days (optional)** และติ๊ก **Calculate shipping date when enabled for this table**')
p('ระบบนับวันและเลือกวันจัดส่งอย่างไร', 'Heading 2')
table(['กติกา', 'ผลต่อวันจัดส่ง'], [
    ('รอบตัดเวลา 12:00 JST', 'ก่อนเที่ยงเริ่มนับจากวันปัจจุบัน ตั้งแต่เที่ยงเริ่มจากวันถัดไป'),
    ('วันผลิต', 'นับจันทร์ถึงเสาร์ โดยข้ามวันอาทิตย์และวันหยุดโรงงาน (type3) จากปฏิทิน Normal'),
    ('วันที่จัดส่งได้', 'ถ้าวันที่คำนวณได้เป็นเสาร์ อาทิตย์ วันหยุดฝ่ายขาย (type2) หรือวันหยุดโรงงาน (type3) ระบบจะเลื่อนไปวันถัดไปที่ส่งได้'),
], [5.0, 11.8])
p('ตัวอย่างเทียบวันจัดส่ง', 'Heading 2')
p('ตั้ง Business days = 10 และอ้างอิงวันที่ 20 พ.ย. 2026 หากไม่มีวันหยุด Normal เพิ่มเติม ก่อนเที่ยงญี่ปุ่นจะได้ **12/01(火)** และตั้งแต่เที่ยงจะได้ **12/02(水)**')
p('ถ้าต้องการซ่อนจำนวนวันไว้ก่อน ให้เปิด **Enable business days switch on the storefront** แล้วเอาติ๊ก **Show business days by default** ออก ลูกค้ากดสวิตช์เพื่อดูจำนวนวันได้')

d.add_page_break()
p('ใช้ Preset และเผยแพร่ตาราง', 'Heading 1')
p('บันทึกและนำ Preset กลับมาใช้', 'Heading 2')
step(1, 'จัดตารางให้เรียบร้อยแล้วตั้งชื่อ Preset กด **Save as preset** เพื่อเก็บหัวข้อ คำอธิบาย โครงตาราง ข้อความ รูปแบบ และค่าคำนวณวันจัดส่ง')
step(2, 'ที่ตารางปลายทาง เลือก Preset แล้วกด **Load** ค่าจาก Preset จะถูกคัดลอกมาใส่ในตารางที่กำลังแก้ ตรวจข้อความและจำนวนวันให้ตรงกับสินค้าปลายทาง')
step(3, 'หากต้องการแก้ Preset ที่บันทึกไว้ ให้เลือก Preset แล้วกด **Update** การแก้ไขจะใช้กับการโหลด Preset ครั้งถัดไป')
p('ใช้สวิตช์เดียวกับหลายตาราง', 'Heading 2')
p('กรอก **Shared switch group** ให้เหมือนกันทุกตาราง เช่น shipping แล้วเปิด **Enable business days switch on the storefront** เฉพาะตารางที่ต้องการวางสวิตช์ ตั้ง **Show business days by default** ที่ตารางนั้น')
p('ตรวจและเผยแพร่', 'Heading 2')
p('กด **Save Draft** เพื่อเก็บฉบับร่าง หรือกด **Publish** เมื่อต้องการให้หน้าสินค้าใช้ค่าที่แก้แล้ว เปิดหน้าสินค้าเพื่อตรวจตาราง วันที่ และสวิตช์แสดงจำนวนวันตามที่ตั้งไว้')
p('แก้ปัญหาที่พบบ่อย', 'Heading 2')
table(['อาการ', 'จุดที่ควรตรวจ'], [
    ('ช่องวันจัดส่งว่าง', 'ตรวจว่าเปิด Enable calculated shipping dates ทั้งตาราง กรอก Business days และเปิดการคำนวณที่ช่องนั้น'),
    ('เห็น 10日 ใต้วันที่', 'เปิดสวิตช์หน้าบ้านและปิด Show business days by default ที่ตารางที่ควบคุมสวิตช์'),
    ('วันที่ต่างจากที่คาดหนึ่งวัน', 'เทียบวันอ้างอิง เวลาตัดรอบ 12:00 JST ค่าจำนวนวัน และข้อมูลวันหยุด Normal ช่วงนั้น'),
    ('รวมช่องไม่ได้', 'เลือกช่องติดกันเป็นสี่เหลี่ยม และตรวจว่าช่องที่กรอก Business days มีจำนวนวันตรงกัน'),
], [5.0, 11.8])

d.save(Path('docs') / 'custom-table-user-guide-th.docx')

