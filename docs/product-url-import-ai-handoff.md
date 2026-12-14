# คู่มือส่งงานให้ AI แก้ Import from URL

ใช้กับโปรเจกต์ Laravel `new-hotmobily` เมื่อนำเข้าหน้าสินค้าจาก `hotmobily.jp` แล้ว **Import Preview**, **Product Content Editor** หรือหน้าสินค้าที่สร้างจาก Draft แสดงผลต่างจากต้นฉบับ

## ข้อความสำหรับส่งให้ AI

เติมข้อมูลในวงเล็บเหลี่ยมและแนบภาพต้นฉบับกับภาพผล Import ของส่วนเดียวกัน ถ้าระบุได้ให้ใส่ชื่อหัวข้อภาษาญี่ปุ่นหรือ Block ID ด้วย

```text
ช่วยตรวจและแก้ Import from URL ในโปรเจกต์ new-hotmobily

URL ต้นฉบับ: [https://hotmobily.jp/products/...]
URL หลัง Import หรือหน้าที่พบปัญหา: [URL หรือบอกว่า Import Preview / Content Editor / หน้าบ้าน]
หัวข้อหรือ Block ID: [...]
ผลที่ได้ตอนนี้: [...]
ผลที่ต้องการ: [...]
Component ที่ควรใช้ ถ้าทราบ: [...]
ภาพประกอบ: [ต้นฉบับและผล Import ที่ขนาดหน้าจอใกล้เคียงกัน]

ดู HTML ต้นฉบับและ DOM หลังหน้าโหลดเสร็จ แล้วเทียบกับ layout และ blocks
ที่ importer สร้าง ระบุว่าปัญหาอยู่ที่การโหลดข้อมูล การจับ component
การบันทึก content หรือการแสดงผล แล้วแก้ที่จุดนั้นในโค้ด

ใช้ component ที่มีอยู่ก่อน ถ้าต้นฉบับหลายหน้ามีโครงสร้างเดียวกัน
ให้จับจากโครงสร้าง HTML และทดสอบกับหน้าอื่นที่ใช้รูปแบบเดียวกัน
เก็บลำดับ section เนื้อหา รูป ลิงก์ และการกดใช้งานให้ครบ
ข้ามฟอร์ม Order / Quote ของต้นฉบับตามพฤติกรรมเดิม

ตรวจผลใน Import Preview หรือเรนเดอร์ Draft ที่สร้างจาก parser
และรันเทสต์ที่เกี่ยวข้อง สรุปสาเหตุ จุดที่แก้ สิ่งที่ตรวจแล้ว
และส่วนที่ยังต้องตั้งค่าเพิ่ม หากมี ใช้ Create Draft หรือ Publish
เมื่อฉันขอให้ทำขั้นตอนนั้น
```

## ไล่หาสาเหตุจากต้นทางถึงหน้าบ้าน

1. **เปิดหน้าต้นฉบับและลองกดส่วนที่มีปัญหา** เทียบที่ขนาดหน้าจอเดียวกัน ถ้าเป็นรูปให้ตรวจ `src`, `data-src`, ลิงก์ขยาย และตำแหน่งในแถว ถ้าเป็นตาราง ตัวกรอง หรือวิดีโอ ให้ดู DOM หลังโต้ตอบและตรวจ Network ว่าต้นฉบับโหลดอะไรเพิ่ม
2. **ดูผลจาก parser ก่อนดู CSS** ตรวจ `summary`, `notes`, `images`, `layout.rows` และ `blocks` ดูชนิดบล็อก ลำดับ คอลัมน์ บล็อกลูกใน Accordion และตำแหน่งก่อนหรือหลังฟอร์ม Order
3. **ตรวจข้อมูลหลัง validation** ถ้า parser ได้ค่าครบแต่ Preview ขาด ให้เทียบก่อนและหลัง `validateLayoutSnapshot()` และ `sanitizePreviewContent()` โดยเฉพาะฟิลด์ที่ซ้อนอยู่ ลิงก์ `#section` และ URL รูป
4. **ตรวจตัวเรนเดอร์เมื่อข้อมูลครบแล้ว** ถ้า Preview กับหน้าบ้านต่างกัน ให้ตรวจ Blade, CSS, JS และการแทน URL รูปใน Preview เทียบกับรูปหลังสร้าง Draft ถ้าข้อมูลหายหลังเปิด Content Editor ให้ตรวจฟอร์มและขั้นตอนเก็บค่าตอน Save
5. **เพิ่มกรณีทดสอบสำหรับจุดที่พังซ้ำได้** ใช้ HTML ตัวอย่างสั้นที่มี wrapper และลำดับลูกแบบเดียวกับต้นฉบับ ถ้าต้องอ่านข้อมูลจาก endpoint ให้จำลองผลตอบกลับในเทสต์ หลีกเลี่ยงการรันสคริปต์จากหน้าต้นฉบับในระบบ Import

## จุดเริ่มต้นในโค้ด

| ไฟล์ | ใช้ตรวจ |
| --- | --- |
| [หน้ารายการสินค้า](../resources/views/admin/products/index.blade.php) | กล่อง Import from URL, ปุ่ม Import Preview และ Create Draft |
| [ProductUrlImportController](../app/Http/Controllers/Api/V1/Admin/ProductUrlImportController.php) | โหลด HTML และข้อมูลเพิ่มเติม ตรวจ Draft เก็บ Preview และจัดการรูป |
| [ProductUrlImportParser](../app/Support/ProductUrlImportParser.php) | ตรวจโครงสร้าง HTML จับคู่ component และสร้าง `layout` กับ `blocks` |
| [LayoutComponentCatalog](../app/Support/LayoutComponentCatalog.php) | ชื่อ component, รหัสที่ใช้ใน layout และกฎ Import |
| [ProductLayoutController](../app/Http/Controllers/Api/V1/Admin/ProductLayoutController.php) และ [ProductPageController](../app/Http/Controllers/Api/V1/Admin/ProductPageController.php) | ตรวจโครงสร้าง layout และค่าของแต่ละบล็อก |
| [Layout Builder](../resources/views/admin/product-layouts/builder.blade.php) และ [Product Content Editor](../resources/views/admin/products/content.blade.php) | การเพิ่มบล็อก แก้เนื้อหา และเก็บค่าก่อนบันทึก |
| [หน้าบ้านสินค้า](../resources/views/products/show.blade.php) และ [ตัวเรนเดอร์บล็อก](../resources/views/products/partials/block.blade.php) | HTML, CSS และ component ที่ใช้ในหน้าบ้านและ Import Preview |
| [เทสต์ parser](../tests/Unit/ProductUrlImportParserTest.php) และ [เทสต์หน้าบ้าน](../tests/Feature/Products/DynamicProductViewTest.php) | ตัวอย่าง HTML จำลองและการตรวจผลหลังเรนเดอร์ |

## กรณีอ้างอิง

- **Diorama Stand** ตาราง HTML เริ่มต้นมีหัวตารางแต่ยังไม่มีแถวราคา เลือกพิมพ์หน้าเดียวหรือสองด้านแล้วหน้าเดิมจึงโหลดข้อมูลราคาเพิ่มเติม ผล Import ควรได้ **Price Matrix** ที่มี 3 ขนาดและ 9 ช่วงจำนวนต่อแบบ แสดงราคาสองบรรทัด เช่น `1,496円` และ `1,360円（税抜）` ส่วนแค็ตตาล็อกควรได้ตัวกรอง 8 หมวด สินค้า 23 รายการ และแบนเนอร์อยู่ระหว่างปุ่มกรองกับการ์ดสินค้า [หน้าต้นฉบับ](https://hotmobily.jp/products/acrylic/dioramastand)
- **Acrylic Stand FAQ** ผล Import ควรได้ **Accordion → FAQ List** พร้อมคำถาม 7 ข้อและคำตอบสั้นกับคำตอบเต็มรายข้อ หัวข้ออยู่ที่ Accordion ตัวนอก ปุ่ม `…詳細表示` เปิดเฉพาะคำตอบเต็มของข้อนั้น เนื้อหา FAQ เก็บในบล็อกและแก้ได้ใน Product Content Editor [หน้าต้นฉบับ](https://hotmobily.jp/products/acrylic/figure.php)

## ตรวจงานก่อนส่งกลับ

- เปิด Import Preview ใหม่ด้วย URL เดิม เพราะ Preview ที่เปิดค้างใช้ผลจากการนำเข้ารอบก่อน และ Draft เดิมต้องแก้แยกหากผู้ใช้ต้องการอัปเดต
- ตรวจเฉพาะจุดที่แก้ทั้งบนเดสก์ท็อปและมือถือเมื่อปัญหาเกี่ยวกับการจัดวาง ลองกดภาพขยาย เปลี่ยนตัวกรอง หรือเปลี่ยนตัวเลือกตามที่บล็อกนั้นรองรับ
- ถ้าเหลือข้อมูลที่ต้นฉบับโหลดไม่สำเร็จหรือโครงสร้างยังจับคู่ไม่ได้ ให้ระบุส่วนที่ขาดในผล Import หรือสรุปงาน พร้อมบอก component ที่ควรใช้

```powershell
php artisan test --compact tests/Unit/ProductUrlImportParserTest.php tests/Feature/Admin/PriceMatrixTest.php tests/Feature/Products/DynamicProductViewTest.php
git diff --check
```
